<?php namespace ewma\processDispatcher\controllers;

class Main extends \Controller
{
    public function __create()
    {
        $this->s(false, [
            'sorting' => [
                'path'      => 'pid',
                'direction' => 'desc',
            ]
        ]);
    }

    public function reload()
    {
        $this->jquery('|')->replace($this->view());
    }

    public function view()
    {
        $v = $this->v('|');

        $processes = $this->getProcessesData();

        $processes = $this->sortProcesses($processes);

        foreach ($processes as $pid => $process) {
            $calcMtime = ap($process, 'mtime/call');

            $v->assign('process', [
                'PID'        => $pid,
                'SYSPID'     => $process['syspid'],
                'CALL_MTIME' => $calcMtime ? \Carbon\Carbon::createFromTimestamp($calcMtime)->format('d.m.Y H:i:s') : '-',
                'PATH'       => ap($process, 'call/0'),
            ]);
        }

        $v->assign([
                       'CONTENT' => false
                   ]);

        $this->css();

        return $v;
    }

    private function sortProcesses($processes)
    {
        $path = $this->s(':sorting/path');
        $direction = $this->s(':sorting/direction');

        uasort($processes, function ($a, $b) use ($path, $direction) {
            if ($direction == 'asc') {
                return ap($a, $path) <=> ap($b, $path);
            } else {
                return ap($b, $path) <=> ap($a, $path);
            }
        });

        return $processes;
    }

    public function getSyspidsByPids()
    {
        $syspidsByPids = [];

        exec('ps -x | grep php\ ./cli\ -j', $ps);

        $appName = $this->_appConfig('name');

        foreach ($ps as $p) {
            preg_match('/\s*(\d{1,5}).*cli\s-j\ (.*)/', $p, $matches);

            $syspid = $matches[1] ?? false;
            $pid = _j($matches[2] ?? '')[1][$appName] ?? false;

            $syspidsByPids[$pid] = $syspid;
        }

        return $syspidsByPids;
    }

    public function getProcessesData()
    {
        $output = [];

        $syspidsByPids = $this->getSyspidsByPids();

        $pidsDir = abs_path('proc/pids');

        foreach (new \DirectoryIterator($pidsDir) as $fileInfo) {
            if ($fileInfo->isDot()) {
                continue;
            }

            if ($fileInfo->isDir()) {
                $pid = $fileInfo->getFilename();

                $output[$pid] = [
                    'pid'    => $pid,
                    'syspid' => $syspidsByPids[$pid] ?? '-',
                    'call'   => jread(abs_path('proc/pids/' . $pid . '/call.json')),
                    'config' => jread(abs_path('proc/pids/' . $pid . '/config.json')),
                    'input'  => jread(abs_path('proc/pids/' . $pid . '/input.json')),
                    'output' => jread(abs_path('proc/pids/' . $pid . '/output.json')),
                    'signal' => read(abs_path('proc/pids/' . $pid . '/signal')),
                    'xpid'   => read(abs_path('proc/pids/' . $pid . '/xpid')),
                    'mtime'  => [
                        'call'   => file_exists(abs_path('proc/pids/' . $pid . '/call.json')) ? filemtime(abs_path('proc/pids/' . $pid . '/call.json')) : 0,
                        'output' => file_exists(abs_path('proc/pids/' . $pid . '/output.json')) ? filemtime(abs_path('proc/pids/' . $pid . '/output.json')) : 0,
                    ],
                ];
            }
        }

        return $output;
    }
}
