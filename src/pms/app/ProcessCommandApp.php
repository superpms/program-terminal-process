<?php

namespace pms\app;

use pms\hook\ProcessHook;
use pms\program\terminalProcess\ProcessWorkState;

/**
 * 由平台管理的常驻进程命令，元数据通过类默认属性读取。
 */
abstract class ProcessCommandApp extends TerminalCommandApp
{
    /** @var string 进程唯一标识，与监控服务标识一致 */
    protected string $uuid = '';

    /** @var int 最大同时运行数量 */
    protected int $maxSize = 1;

    /** @var string 完整启动命令，包含解释器和运行参数 */
    protected string $command = '';

    /** @var string 所属应用分类值 */
    protected string $classify = '';

    /** @var bool 是否由命令上报运行实例的工作状态 */
    protected bool $reportsWorkState = false;

    protected ?ProcessWorkState $workState = null;

    /** 在启动监控时为声明了工作上报的命令绑定独立实例。 */
    final public function initializeWorkState(int $keepAliveInterval): ?string
    {
        if (!$this->reportsWorkState) {
            return null;
        }
        $this->workState ??= new ProcessWorkState(
            $keepAliveInterval,
            ProcessHook::$observer?->started($this->name, getmypid())
        );
        return $this->workState->instanceId;
    }
}
