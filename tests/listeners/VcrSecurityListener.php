<?php

use PHPUnit\Framework\TestListener;
use PHPUnit\Framework\TestListenerDefaultImplementation;
use PHPUnit\Framework\TestSuite;

class VcrSecurityListener implements TestListener
{
    use TestListenerDefaultImplementation;

    private $dataChanged = null;

    private function sensitiveData() {
      return [
        'BOLETOSIMPLES_APP_ID' => getenv('BOLETOSIMPLES_APP_ID'),
        'BOLETOSIMPLES_APP_SECRET' => getenv('BOLETOSIMPLES_APP_SECRET'),
        'BOLETOSIMPLES_ACCESS_TOKEN' => getenv('BOLETOSIMPLES_ACCESS_TOKEN'),
        'BOLETOSIMPLES_CLIENT_CREDENTIALS_TOKEN' => getenv('BOLETOSIMPLES_CLIENT_CREDENTIALS_TOKEN')
      ];
    }

    /**
     * Replaces text in every fixture file without going through a shell,
     * so values coming from environment variables are never interpreted.
     */
    private function replaceInFixtures($search, $replace) {
      $dir = dirname(__FILE__) . '/../fixtures';
      if (!is_dir($dir)) {
        return;
      }
      $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
      foreach ($files as $file) {
        if (!$file->isFile()) {
          continue;
        }
        $path = $file->getPathname();
        $content = file_get_contents($path);
        $updated = str_replace($search, $replace, $content);
        if ($updated !== $content) {
          file_put_contents($path, $updated);
        }
      }
    }

    public function startTestSuite(TestSuite $suite): void {
      if ($this->dataChanged !== null) {
        return;
      }
      foreach($this->sensitiveData() as $k => $v) {
        if($v) {
          $this->replaceInFixtures($k, $v);
        }
      }
      $this->dataChanged = $this->sensitiveData();
    }

    public function endTestSuite(TestSuite $suite): void {
      if ($this->dataChanged === null) {
        return;
      }
      foreach($this->dataChanged as $k => $v) {
        if($v) {
          $this->replaceInFixtures($v, $k);
        }
      }
      $this->dataChanged = null;
    }
}