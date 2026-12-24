<?php

namespace pms\program\terminalProcess;

use pms\facade\RDb;
use pms\hook\ProcessHook;
use Throwable;

/** 由命令实例上报工作状态及开始时间。 */
final class ProcessWorkState
{
    private const KEY_PREFIX = 'process:work:';

    public readonly string $instanceId;

    private ?int $startedAt = null;

    public function __construct(private readonly int $keepAliveInterval, ?string $instanceId = null)
    {
        $this->instanceId = $instanceId ?? bin2hex(random_bytes(16));
    }

    /** 开始一项独立工作，登记实际开始时间。 */
    public function start(): void
    {
        $this->startedAt = time();
        $this->publish('working');
    }

    /** 命令就绪，当前没有正在处理的工作。 */
    public function idle(): void
    {
        $this->startedAt = null;
        $this->publish('idle');
    }

    /** 登记命令实例运行异常。 */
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
        if ($value === null) {
            return null;
        }
        $state = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        return [
            'status' => $state['status'],
            'started_at' => $state['started_at'],
        ];
    }

    /** 给已有状态续期，长任务无需在执行中重复上报。 */
    public static function renew(string $instanceId, int $keepAliveInterval, ?TerminalProcessRedisModule $target = null): void
    {
        try {
            RDb::expire(self::KEY_PREFIX . $instanceId, $keepAliveInterval * 2);
        } catch (Throwable $error) {
            ProcessHook::reportError('renew', '进程工作状态续期失败 ' . $error->getMessage(), $target);
        }
    }

    /** 工作状态为观测数据，写入失败交由进程日志记录。 */
    private function publish(string $status): void
    {
        try {
            $state = json_encode([
                'status' => $status,
                'started_at' => $this->startedAt,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            if (!RDb::setex(self::KEY_PREFIX . $this->instanceId, $this->keepAliveInterval * 2, $state)) {
                ProcessHook::reportError('publish', '进程工作状态写入失败 ' . $status);
            }
        } catch (Throwable $error) {
            ProcessHook::reportError('publish', '进程工作状态写入失败 ' . $error->getMessage());
        }
    }
}
