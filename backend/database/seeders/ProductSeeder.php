<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $products = [
            [
                'slug' => 'creme',
                'name' => 'Layered Crème',
                'price' => 850,
                'image' => 'assets/images/layered-creme-tray.png',
                'images' => ['assets/images/layered-creme.png'],
                'description' => "Fluffy, impossibly creamy, with a pull that feels almost like ice cream — but isn't — our <strong>silken cream</strong> is layered over <strong>Mama's homemade biscuit</strong> and crowned with a thick layer of <strong>feuilletine and fine chocolate</strong>, giving an extra kick of flavor and crunch for your taste buds.",
                'allergens' => 'contains dairy, eggs, nuts and gluten',
                'days_in_advance' => 1,
                'last_order_time' => '9:00 PM',
                'servings' => '6-8 servings',
            ],
            [
                'slug' => 'halawa',
                'name' => 'Layered Halawa',
                'price' => 870,
                'image' => 'assets/images/layered-halawa.png',
                'description' => "Our <strong>own halawa, made in-house</strong>, folded into a from-scratch cream with a kick of coffee that pairs perfectly with it, layered over <strong>Mama's homemade biscuit</strong> and finished with <strong>halawa shaar and pistachios</strong> on top. Familiar, then suddenly not.",
                'allergens' => 'contains dairy, eggs, nuts, sesame and gluten',
                'days_in_advance' => 1,
                'last_order_time' => '9:00 PM',
                'servings' => '6-8 servings',
            ],
            [
                'slug' => 'dulce',
                'name' => 'Layered Dulce de Leche',
                'price' => 930,
                'image' => 'assets/images/layered-dolce-tray.png',
                'images' => ['assets/images/layered-dolce.png'],
                'description' => 'Golden, <strong>buttery dulce de leche cream</strong> with a subtle coffee infusion that deepens the flavor, folded over <strong>Mama\'s homemade biscuit</strong> and crowned with our toasted, <strong>caramelized nuts</strong>. Deep, luxurious, and quietly indulgent.',
                'allergens' => 'contains dairy, eggs, nuts and gluten',
                'days_in_advance' => 1,
                'last_order_time' => '9:00 PM',
                'servings' => '6-8 servings',
            ],
            [
                'slug' => 'pistachio',
                'name' => 'Layered Pistachio',
                'price' => 960,
                'image' => 'assets/images/layered-pistachio.png',
                'description' => 'An emerald dream. Our <strong>velvet pistachio cream</strong>, layered between <strong>Mama\'s homemade biscuit</strong> and finished with <strong>white chocolate and crushed pistachios</strong>, carries that Arabic, mastik-earthy aroma through the core. Elegant, nutty, and mesmerizing.',
                'allergens' => 'contains dairy, eggs, nuts and gluten',
                'days_in_advance' => 1,
                'last_order_time' => '9:00 PM',
                'servings' => '6-8 servings',
            ],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(['slug' => $product['slug']], $product);
        }
    }
}
