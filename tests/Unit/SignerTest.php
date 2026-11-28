<?php

namespace Tests\Unit;

use App\Release\Signer;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SignerTest extends TestCase
{
    public function test_a_signature_verifies_with_its_public_key(): void
    {
        $pair = Signer::generateKeyPair();
        $signature = Signer::sign('manifest', $pair['secret']);

        $this->assertTrue(Signer::verify('manifest', $signature, [$pair['public']]));
    }

    public function test_changed_data_does_not_verify(): void
    {
        $pair = Signer::generateKeyPair();
        $signature = Signer::sign('manifest', $pair['secret']);

        $this->assertFalse(Signer::verify('manifesT', $signature, [$pair['public']]));
    }

    public function test_a_different_key_does_not_verify(): void
    {
        $signature = Signer::sign('manifest', Signer::generateKeyPair()['secret']);

        $this->assertFalse(Signer::verify('manifest', $signature, [Signer::generateKeyPair()['public']]));
    }

    public function test_any_key_of_the_list_may_match(): void
    {
        $old = Signer::generateKeyPair();
        $new = Signer::generateKeyPair();
        $signature = Signer::sign('manifest', $old['secret']);

        $this->assertTrue(Signer::verify('manifest', $signature, [$new['public'], $old['public']]));
    }

    public function test_malformed_input_is_not_valid_and_does_not_throw(): void
    {
        $pair = Signer::generateKeyPair();

        $this->assertFalse(Signer::verify('manifest', 'not base64!!', [$pair['public']]));
        $this->assertFalse(Signer::verify('manifest', base64_encode('short'), [$pair['public']]));
        $this->assertFalse(Signer::verify('manifest', Signer::sign('manifest', $pair['secret']), ['garbage', '']));
        $this->assertFalse(Signer::verify('manifest', Signer::sign('manifest', $pair['secret']), []));
    }

    public function test_signing_with_a_malformed_key_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Signer::sign('manifest', base64_encode('short'));
    }
}
