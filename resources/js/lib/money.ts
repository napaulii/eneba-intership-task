const formatter = new Intl.NumberFormat('en-IE', {
    style: 'currency',
    currency: 'EUR',
});

/** Prices travel as integer cents; format them only for display. */
export function formatPrice(cents: number): string {
    return formatter.format(cents / 100);
}
