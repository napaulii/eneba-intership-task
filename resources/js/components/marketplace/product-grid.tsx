import { ProductCard } from '@/components/marketplace/product-card';
import type { ProductCard as ProductCardData } from '@/types/marketplace';

export function ProductGrid({ products }: { products: ProductCardData[] }) {
    return (
        <div className="grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-4">
            {products.map((product) => (
                <ProductCard key={product.id} product={product} />
            ))}
        </div>
    );
}
