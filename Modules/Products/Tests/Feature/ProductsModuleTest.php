<?php

namespace Modules\Products\Tests\Feature;

use Tests\TestCase;

class ProductsModuleTest extends TestCase
{
    public function test_index_requires_authentication(): void
    {
        $this->get('/module/products')->assertRedirect();
    }
}
