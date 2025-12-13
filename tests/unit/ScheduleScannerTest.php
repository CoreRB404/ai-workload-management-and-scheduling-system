<?php
use PHPUnit\Framework\TestCase;

final class ScheduleScannerTest extends TestCase
{
	public function testSkipped(): void
	{
		$this->markTestSkipped('ScheduleScannerTest removed as part of revert.');
	}
}
