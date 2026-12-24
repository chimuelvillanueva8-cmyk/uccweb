<?php

use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class ChurchPathTest extends CIUnitTestCase
{
    public function testNavigationPathsAreRootRelative(): void
    {
        $this->assertSame('/', church_path());
        $this->assertSame('/', church_path('/'));
        $this->assertSame('/admin/login', church_path('admin/login'));
        $this->assertSame('/assets/site.css', church_path('/assets/site.css'));
    }

    public function testAbsoluteHttpAssetUrlsArePreserved(): void
    {
        $this->assertSame('https://images.example.org/church.webp', church_path('https://images.example.org/church.webp'));
    }
}
