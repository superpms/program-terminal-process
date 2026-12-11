<?php

namespace pms\service;

use Exception;
use pms\annotate\TerminalCommandProcessMonitor;
use pms\app\ProcessCommandApp;
use pms\app\ServiceApp;
use pms\facade\Path;
use pms\hook\TerminalLifecycleHook;
use ReflectionAttribute;
use ReflectionClass;

class TerminalCommandProcessMonitorService extends ServiceApp
{
    public static string $lifecycle = LIFECYCLE_SANDBOX_BOOTED;

    public static string $hookClass = TerminalLifecycleHook::class;

    public static function entry($commandName, $argv, $commandLIst, ReflectionClass $class, $obj): void
	{
        $needOutsideProcessMonitor = class_annotate_attrs($class, TerminalCommandProcessMonitor::class, true);
        if (!empty($needOutsideProcessMonitor)) {
            static::needOutsideProcessMonitor($needOutsideProcessMonitor, $obj instanceof ProcessCommandApp ? $obj : null);
        }
    }

    protected static function needOutsideProcessMonitor(ReflectionAttribute $attribute, ?ProcessCommandApp $command): void
    {
        $arg = $attribute->getArguments();
        if (count($arg) < 2) {
            throw new Exception("TerminalCommandProcessMonitor 注解 参数错误");
        }
        $taskUUID = $arg[0];
        $keepAliveInterval = $arg[1];
        $workInstance = $command?->initializeWorkState($keepAliveInterval);
        $workArgument = $workInstance === null ? '' : ' ' . escapeshellarg($workInstance);
        $root = Path::getRoot();
        $myPid = getmypid();
        $logPath = Path::getRuntime('/terminal/log');
        dir_create($logPath);
        call_php_script($root, "php pms terminal-process-monitor {$myPid} {$taskUUID} {$keepAliveInterval}{$workArgument}", "{$logPath}/{$myPid}.$taskUUID.monitor.pid");
    }

}
