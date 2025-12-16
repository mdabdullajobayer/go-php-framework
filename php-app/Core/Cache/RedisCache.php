<?php

namespace Core\Cache;

class RedisCache implements CacheInterface
{
    private \Redis $redis;
    
    public function __construct(string $host = '127.0.0.1', int $port = 6379)
    {
        $this->redis = new \Redis();
        $this->redis->connect($host, $port);
    }
    
    public function get(string $key): mixed
    {
        $value = $this->redis->get($key);
        return $value === false ? null : unserialize($value);
    }
    
    public function set(string $key, mixed $value, int $ttl = 3600): bool
    {
        return $this->redis->setex($key, $ttl, serialize($value));
    }
    
    public function delete(string $key): bool
    {
        return $this->redis->del($key) > 0;
    }
    
    public function clear(): bool
    {
        return $this->redis->flushDB();
    }
    
    public function has(string $key): bool
    {
        return $this->redis->exists($key) > 0;
    }
}