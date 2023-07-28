<?php
declare(strict_types=1);
namespace atf\Core;
use PHPUnit\Framework\TestCase;

class Bar extends AnObject
{
    public $publicProperty;
    protected $protectedProperty;
    private $privateProperty;
}

class AnObjectTest extends TestCase
{
    public function testCreate(): void
    {
        // Direct creation of HTML objects is not permitted.
        $this->expectException("Error");
        $html = new Html( 'p' );
    }
    
    public function testPrivateProperty(): void
    {
        $o = new Bar();
        $this->expectExceptionMessage("privateProperty");
        $o->privateProperty = 1;
    }
    
    public function testProtectedProperty(): void
    {
        $o = new Bar();
        $this->expectExceptionMessage("protectedProperty");
        $o->protectedProperty = 1;
    }
    
    public function testMissingProperty(): void
    {
        $o = new Bar();
        $o->publicProperty = 1;
        $this->assertSame($o->publicProperty, 1);
        $this->expectExceptionMessage("missingProperty");
        $o->missingProperty = 1;
    }
}