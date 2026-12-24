# 监控一个命令

## 添加注解

```php
use pms\annotate\TerminalCommandProcessMonitor;
use pms\app\TerminalCommandApp;

#[TerminalCommandProcessMonitor('daily-settlement', 60)]
class DailySettlementCommand extends TerminalCommandApp
{
    protected string $name = 'daily-settlement';

    public function entry(): void
    {
        while (true) {
            // do work
            sleep(10);
        }
    }
}
```

注解参数:

| 参数 | 类型 | 说明 |
| --- | --- | --- |
| `taskUUID` | string | 服务标识，会进入 Redis 服务维度 |
| `keepAliveInterval` | int | Redis 状态 TTL 和心跳间隔基准 |

`TerminalCommandProcessMonitorService` 要求注解至少有两个参数，否则抛出 `TerminalCommandProcessMonitor 注解 参数错误`。

## 启动后发生什么

业务命令进入终端沙箱后，服务从命令注解读取任务标识和心跳间隔。启用工作状态上报的命令通过 `ProcessHook::$observer` 取得宿主分配的实例编号。监控命令沿用该编号，按 Redis 心跳更新状态。监控命令的输出交给系统空设备。

## 监控命令行为

`terminal-process-monitor` 接收四个位置参数:

| 参数名 | 说明 |
| --- | --- |
| `p` | 被监控 pid |
| `u` | 服务标识 |
| `expired` | 保持活动间隔，默认 `20` |
| `work_instance` | 可选，工作状态实例编号 |

命令会:

1. 创建 `TerminalProcessRedisModule`
2. 调用 `start()` 初始化进程地址和开始时间
3. 循环检查 `has_process($pid)`
4. 目标 pid 存活时调用 `heartbeat(6)`
5. 目标 pid 消失时由监控进程调用宿主观察器的 exited 方法并退出

循环间隔固定为 `sleep(5)`。

## 读取状态

```php
use pms\program\terminalProcess\TerminalProcessRedisDriver;

$serviceAddress = TerminalProcessRedisDriver::createServiceAddress('daily-settlement');
$keys = TerminalProcessRedisDriver::getService($serviceAddress);
$process = TerminalProcessRedisDriver::getProcess($keys[0] ?? '');
```

`getProcess()` 返回 `TerminalProcessRedisModule` 对象或 `null`。
