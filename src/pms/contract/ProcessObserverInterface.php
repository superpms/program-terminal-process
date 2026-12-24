<?php

namespace pms\contract;

use pms\program\terminalProcess\TerminalProcessRedisModule;

/** 宿主在业务进程和旁路监控进程间共用的生命周期观察入口。 */
interface ProcessObserverInterface
{
    /** 在工作进程内建立实例，返回宿主分配的实例标识。 */
    public function started(string $name, int $pid): ?string;

    /** 状态上报异常，监控端提供目标实例，工作进程使用自身实例。 */
    public function error(string $stage, string $message, ?TerminalProcessRedisModule $target): void;

    /** 在监控进程内报告目标进程已退出。 */
    public function exited(string $name, string $instanceId, int $pid): void;
}
