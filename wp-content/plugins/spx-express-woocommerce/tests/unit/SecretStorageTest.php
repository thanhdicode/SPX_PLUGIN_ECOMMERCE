<?php
use PHPUnit\Framework\TestCase;
final class SecretStorageTest extends TestCase {
	public function test_secret_is_never_plaintext(): void { $store=new SPX_Secret_Storage('test-salt');$cipher=$store->encrypt('top-secret');if(''===$cipher){$this->markTestSkipped('No Sodium/OpenSSL AEAD extension.');}$this->assertStringNotContainsString('top-secret',$cipher);$this->assertSame('top-secret',$store->decrypt($cipher)); }
}
