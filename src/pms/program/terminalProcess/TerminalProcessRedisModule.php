<?php

namespace pms\program\terminalProcess;

use pms\module\TerminalProcessModule;

/**
 * @property int $space 内存空间;
 * @property int $service_name;
 * @property int $service_address 服务内存地址;
 * @property int $keep_alive_interval 保持活动间隔;
 * @property int $pid;
 * @property int $address 进程内存地址;
 * @property int $start_time;
 * @property int $active_time;
 * @property ?string $work_instance 工作状态实例标识；
 * @method $this setKeepAliveInterval(int $keepAliveInterval)
 */
class TerminalProcessRedisModule extends TerminalProcessModule
{

    protected string $processDriver = TerminalProcessRedisDriver::class;

    /** 更新存活记录，同时为该实例已上报的工作状态续期。 */
    public function active(): bool
    {
        $active = parent::active();
        if ($active && isset($this->work_instance)) {
            ProcessWorkState::renew($this->work_instance, $this->keep_alive_interval, $this);
        }
        return $active;
    }
}
