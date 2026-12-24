<?php

namespace pms\program\terminalProcess\command;

use pms\app\TerminalCommandProcessRedisApp;
use pms\hook\ProcessHook;

class TerminalCommandProcessMonitorCommand extends TerminalCommandProcessRedisApp
{
    protected string $name = 'terminal-process-monitor';
    protected array $validate = [
        'p' => [
            'type' => COMMAND_ARGUMENT_TYPE,
            'des' => 'pid',
            'required' => true
        ],
        'u' => [
            'type' => COMMAND_ARGUMENT_TYPE,
            'des' => '服务标识',
        ],
        'expired' => [
            'type' => COMMAND_ARGUMENT_TYPE,
            'des' => '保持活动间隔',
            'default' => 20
        ],
        'work_instance' => [
            'type' => COMMAND_ARGUMENT_TYPE,
            'des' => '工作状态实例标识',
        ],
    ];

    /** 续期存活实例，目标进程消失后向宿主报告退出。 */
    public function entry(): void
    {
        $p = (int)$this->input->getArgument('p');
        $u = $this->input->getArgument('u');
        $expired = (int)$this->input->getArgument('expired');
        $this->taskUUID = $u;
        $this->keepAliveInterval = $expired;
        $this->processStart($p);
        $workInstance = $this->input->getArgument('work_instance');
        if ($workInstance !== null) {
            $this->terminalProcess->work_instance = $workInstance;
        }

        while (has_process($p)) {
            try {
                $this->heartbeat(6);
            } catch (\Throwable $error) {
                ProcessHook::reportError('heartbeat', $error->getMessage(), $this->terminalProcess);
                throw $error;
            }
            sleep(5);
        }
        $definition = ProcessHook::get($u);
        if ($definition !== null && $workInstance !== null) {
            ProcessHook::$observer?->exited($definition['name'], $workInstance, $p);
        }
    }
}
