package main

import (
    "bufio"
    "context"
    "encoding/json"
    "log"
    "os/exec"
    "sync"
    // "time"
)

// TaskPayload: Go -> PHP এর জন্য ইনপুট ডেটা স্ট্রাকচার
type TaskPayload struct {
    Route    string                 `json:"route"`
    Metadata map[string]interface{} `json:"metadata"`
    Data     map[string]interface{} `json:"data"`
}

// ResultPayload: PHP -> Go এর জন্য আউটপুট ডেটা স্ট্রাকচার
type ResultPayload struct {
    Status  string                 `json:"status"`
    Result  map[string]interface{} `json:"result"`
    Message string                 `json:"message"` // এররের ক্ষেত্রে
}

// Global Worker Pool Channel
var workerPool = make(chan struct{}, MAX_WORKERS)
var once sync.Once

// AcquireWorker: Worker Pool থেকে একটি টোকেন নেয়
func AcquireWorker() {
    // শুধুমাত্র একবার সব worker-কে pool এ যোগ করা হয়
    once.Do(func() {
        for i := 0; i < MAX_WORKERS; i++ {
            workerPool <- struct{}{}
        }
    })
    <-workerPool
}

// ReleaseWorker: Worker Pool এ টোকেন ফেরত দেয়
func ReleaseWorker() {
    workerPool <- struct{}{}
}

// ExecuteTask: PHP Worker এর সাথে যোগাযোগ করে, টাইমআউট হ্যান্ডেল করে
func ExecuteTask(ctx context.Context, payload TaskPayload) (ResultPayload, error) {
    // 1. Worker Pool থেকে Worker অ্যাক্সেস
    AcquireWorker()
    defer ReleaseWorker() // রিকোয়েস্ট শেষ হলে টোকেন ফেরত

    // 2. PHP Worker প্রসেস তৈরি ও চালাও
    cmd := exec.CommandContext(ctx, "php", PHP_WORKER_PATH)
    
    // STDIN/STDOUT সেটআপ
    stdin, _ := cmd.StdinPipe()
    stdout, _ := cmd.StdoutPipe()
    
    // প্রসেসটি শুরু করা
    if err := cmd.Start(); err != nil {
        log.Printf("Error starting PHP worker: %v", err)
        return ResultPayload{}, err
    }
    
    // 3. Go -> PHP (STDIN): টাস্কPayload পাঠান
    inputJSON, _ := json.Marshal(payload)
    if _, err := stdin.Write(append(inputJSON, '\n')); err != nil {
        log.Printf("Error writing to worker: %v", err)
        cmd.Process.Kill()
        return ResultPayload{}, err
    }
    stdin.Close()
    
    // 4. PHP -> Go (STDOUT): ফলাফল পড়ুন
    scanner := bufio.NewScanner(stdout)
    var resultJSON string
    if scanner.Scan() {
        resultJSON = scanner.Text()
    }

    // 5. টাইমআউট / প্রসেস শেষ হওয়ার জন্য অপেক্ষা
    err := cmd.Wait()
    
    // 6. টাইমআউট লজিক
    if ctx.Err() == context.DeadlineExceeded {
        log.Printf("Worker for route %s timed out and was killed.", payload.Route)
        // cmd.Process.Kill() automatically handled by exec.CommandContext on timeout
        return ResultPayload{Status: "error", Message: "Task timed out"}, ctx.Err()
    }
    if err != nil && err.Error() != "signal: killed" { // "signal: killed" টাইমআউটের কারণে হয়
        log.Printf("Worker exited with error: %v", err)
        return ResultPayload{Status: "error", Message: "Worker process error"}, err
    }
    
    // 7. JSON আনমার্শাল
    var result ResultPayload
    if err := json.Unmarshal([]byte(resultJSON), &result); err != nil {
        log.Printf("Error unmarshaling worker result: %v. Raw output: %s", err, resultJSON)
        return ResultPayload{Status: "error", Message: "Invalid JSON response"}, err
    }

    return result, nil
}