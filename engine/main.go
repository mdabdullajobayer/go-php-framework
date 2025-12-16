package main

import (
    "context"
    "encoding/json"
    "fmt"
    "io"
    "log"
    "net/http"
    "sync"
    "time"
    "runtime"
)

type Metrics struct {
    mu               sync.RWMutex
    TotalRequests    int64
    FailedRequests   int64
    AvgResponseTime  time.Duration
    ActiveWorkers    int
}

var metrics = &Metrics{}

func (m *Metrics) IncrementRequests() {
    m.mu.Lock()
    defer m.mu.Unlock()
    m.TotalRequests++
}

func (m *Metrics) IncrementFailed() {
    m.mu.Lock()
    defer m.mu.Unlock()
    m.FailedRequests++
}
// Main HTTP handler
func handleRequest(w http.ResponseWriter, r *http.Request) {
    route := r.URL.Path
    method := r.Method
    
    // Default timeout
    timeoutSeconds := 10
    
    // Check if this is a parallel route
    isParallel := route == "/heavy/parallel" && method == "POST"
    if isParallel {
        timeoutSeconds = 7
    }

    // 1. Context setup with timeout
    ctx, cancel := context.WithTimeout(r.Context(), time.Duration(timeoutSeconds)*time.Second)
    defer cancel()

    log.Printf("Request received: %s %s (Timeout: %ds)", method, route, timeoutSeconds)

    var finalResult ResultPayload
    var err error

    if isParallel {
        // 2. Parallel Fan-Out Logic (for demo)
        finalResult, err = executeParallelTasks(ctx, route, r)
    } else {
        // 3. Single Task Execution (normal request)
        finalResult, err = executeSingleTask(ctx, route, r)
    }

    // 4. Response handling
    w.Header().Set("Content-Type", "application/json")
    if err != nil || finalResult.Status == "error" {
        if ctx.Err() == context.DeadlineExceeded {
            w.WriteHeader(http.StatusGatewayTimeout)
        } else {
            w.WriteHeader(http.StatusInternalServerError)
        }
        json.NewEncoder(w).Encode(map[string]interface{}{
            "success": false,
            "error": finalResult.Message,
        })
        return
    }

    json.NewEncoder(w).Encode(finalResult.Result)
}

// executeSingleTask: Handle a single request through PHP framework
func executeSingleTask(ctx context.Context, route string, r *http.Request) (ResultPayload, error) {
    // Parse query parameters
    queryParams := make(map[string]interface{})
    for key, values := range r.URL.Query() {
        if len(values) == 1 {
            queryParams[key] = values[0]
        } else {
            queryParams[key] = values
        }
    }

    // Parse request body (for POST, PUT, PATCH, DELETE)
    bodyData := make(map[string]interface{})
    if r.Method == "POST" || r.Method == "PUT" || r.Method == "PATCH" || r.Method == "DELETE" {
        bodyBytes, err := io.ReadAll(r.Body)
        if err == nil && len(bodyBytes) > 0 {
            // Try to parse as JSON
            if err := json.Unmarshal(bodyBytes, &bodyData); err != nil {
                log.Printf("Warning: Could not parse request body as JSON: %v", err)
            }
        }
        r.Body.Close()
    }

    // Prepare task payload for PHP framework
    payload := TaskPayload{
        Route: route,
        Metadata: map[string]interface{}{
            "timeout": 10,
        },
        Data: map[string]interface{}{
            "method": r.Method,
            "query":  queryParams,
            "body":   bodyData,
            "headers": extractHeaders(r),
        },
    }

    return ExecuteTask(ctx, payload)
}

// extractHeaders: Extract important headers from the request
func extractHeaders(r *http.Request) map[string]string {
    headers := make(map[string]string)
    
    // Add important headers
    if auth := r.Header.Get("Authorization"); auth != "" {
        headers["authorization"] = auth
    }
    if contentType := r.Header.Get("Content-Type"); contentType != "" {
        headers["content-type"] = contentType
    }
    if accept := r.Header.Get("Accept"); accept != "" {
        headers["accept"] = accept
    }
    
    return headers
}

// executeParallelTasks: Send multiple parallel tasks to PHP workers (demo feature)
func executeParallelTasks(ctx context.Context, route string, r *http.Request) (ResultPayload, error) {
    tasks := 3 // 3 parallel sub-tasks for demo
    results := make(chan ResultPayload, tasks)
    var wg sync.WaitGroup

    log.Printf("Starting %d parallel tasks for %s", tasks, route)

    // Parse request body once
    bodyData := make(map[string]interface{})
    if r.Method == "POST" {
        bodyBytes, err := io.ReadAll(r.Body)
        if err == nil && len(bodyBytes) > 0 {
            json.Unmarshal(bodyBytes, &bodyData)
        }
        r.Body.Close()
    }

    for i := 1; i <= tasks; i++ {
        wg.Add(1)
        
        // Each sub-task runs in a separate goroutine
        go func(taskID int) {
            defer wg.Done()
            
            subRoute := fmt.Sprintf("%s/task/%d", route, taskID)
            
            // Each sub-task goes to a different PHP worker
            payload := TaskPayload{
                Route: subRoute,
                Metadata: map[string]interface{}{"timeout": 5},
                Data: map[string]interface{}{
                    "method":  r.Method,
                    "task_id": taskID,
                    "body":    bodyData,
                },
            }

            result, err := ExecuteTask(ctx, payload)
            if err == nil && result.Status == "ok" {
                results <- result
            } else {
                log.Printf("Parallel Task %d failed: %v", taskID, err)
            }
        }(i)
    }

    // Wait for all goroutines to complete
    wg.Wait()
    close(results)

    // Fan-In: Merge all results
    mergedResult := make(map[string]interface{})
    for res := range results {
        for k, v := range res.Result {
            mergedResult[k] = v
        }
    }

    return ResultPayload{Status: "ok", Result: mergedResult}, nil
}


func healthCheckHandler(w http.ResponseWriter, r *http.Request) {
    w.Header().Set("Content-Type", "application/json")
    
    health := map[string]interface{}{
        "status": "healthy",
        "workers": map[string]interface{}{
            "max":       MAX_WORKERS,
            "available": len(workerPool),
        },
        "system": map[string]interface{}{
            "goroutines": runtime.NumGoroutine(),
            "memory_mb":  getMemoryUsage(),
        },
    }
    
    json.NewEncoder(w).Encode(health)
}

func getMemoryUsage() uint64 {
    var m runtime.MemStats
    runtime.ReadMemStats(&m)
    return m.Alloc / 1024 / 1024
}


func main() {
    http.HandleFunc("/", handleRequest)
    log.Printf("Go Engine listening on %s. Max PHP Workers: %d", LISTEN_PORT, MAX_WORKERS)
    log.Fatal(http.ListenAndServe(LISTEN_PORT, nil))
}