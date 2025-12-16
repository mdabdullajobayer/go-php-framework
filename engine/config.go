package main

const (
    // MAX_WORKERS: Go Engine-এ সর্বোচ্চ কতগুলি PHP প্রসেস একই সময়ে চলতে পারবে
    MAX_WORKERS = 100
    // PHP_WORKER_PATH: PHP Worker স্ক্রিপ্টের পাথ
    PHP_WORKER_PATH = "php-app/worker.php"
    // LISTEN_PORT: Go Engine যে পোর্টে লিসেন করবে
    LISTEN_PORT = ":8080"
)