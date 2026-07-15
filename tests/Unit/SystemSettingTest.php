<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\SystemSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SystemSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_set_and_get_option_without_encryption(): void
    {
        SystemSetting::setOption('test_key', 'test_value', false);

        $this->assertSame('test_value', SystemSetting::getOption('test_key'));
        
        $setting = SystemSetting::where('key', 'test_key')->first();
        $this->assertNotNull($setting);
        $this->assertSame('test_value', $setting->value);
        $this->assertFalse($setting->is_encrypted);
    }

    public function test_can_set_and_get_option_with_encryption(): void
    {
        SystemSetting::setOption('secret_key', 'super_secret', true);

        $this->assertSame('super_secret', SystemSetting::getOption('secret_key'));
        
        $setting = SystemSetting::where('key', 'secret_key')->first();
        $this->assertNotNull($setting);
        $this->assertNotSame('super_secret', $setting->value); // Should be encrypted
        $this->assertTrue($setting->is_encrypted);
    }

    public function test_get_option_returns_default_when_not_found(): void
    {
        $this->assertSame('default_val', SystemSetting::getOption('non_existent', 'default_val'));
    }

    public function test_get_option_returns_null_when_value_is_null(): void
    {
        SystemSetting::setOption('nullable_key', null, false);
        $this->assertNull(SystemSetting::getOption('nullable_key'));
    }
}
