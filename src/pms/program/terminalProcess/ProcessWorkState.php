<?php

namespace pms\program\terminalProcess;

use pms\facade\RDb;
use Throwable;

/** 由命令实例上报当前工作，监控进程只维护记录的有效期。 */
final class ProcessWorkState
{
    private const KEY_PREFIX = 'process:work:';

    public readonly string $instanceId;

    private ?int $startedAt = null;
    private ?string $description = null;
    private ?string $taskId = null;

    public function __construct(private readonly int $keepAliveInterval)
    {
        $this->instanceId = bin2hex(random_bytes(16));
    }

    /** 开始一项独立工作，登记实际开始时间。 */
    public function start(string $description, ?string $taskId = null): void
    {
        $this->startedAt = time();
        $this->description = $description;
        $this->taskId = $taskId;
        $this->publish('working');
    }

    /** 命令就绪，当前没有正在处理的工作。 */
    public function idle(): void
    {
        $this->startedAt = null;
        $this->description = null;
        $this->taskId = null;
        $this->publish('idle');
    }

    /** 工作异常时保留本次任务及开始时间。 */
    public function fail(): void
    {
        $this->publish('error');
    }

    /** 读取指定进程实例的工作状态。 */
    public static function read(?string $instanceId): ?array
    {
        if ($instanceId === null) {
            return null;
        }
        $value = RDb::get(self::KEY_PREFIX . $instanceId);
        return $value === null ? null : json_decode($value, true, 512, JSON_THROW_ON_ERROR);
    }

    /** 给已有状态续期，长任务无需在执行中重复上报。 */
    public static function renew(string $instanceId, int $keepAliveInterval): void
    {
        try {
            RDb::expire(self::KEY_PREFIX . $instanceId, $keepAliveInterval * 2);
        } catch (Throwable $error) {
            error_log('进程工作状态续期失败：' . $error::class);
        }
    }

    /** 工作状态为观测数据，写入失败交由进程日志记录。 */
    private function publish(string $status): void
    {
        try {
            $state = json_encode([
                'status' => $status,
                'started_at' => $this->startedAt,
                'description' => $this->description,
                'task_id' => $this->taskId,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            if (!RDb::setex(self::KEY_PREFIX . $this->instanceId, $this->keepAliveInterval * 2, $state)) {
                error_log('进程工作状态写入失败：' . $status);
            }
        } catch (Throwable $error) {
            error_log('进程工作状态写入失败：' . $error::class);
        }
    }
}
