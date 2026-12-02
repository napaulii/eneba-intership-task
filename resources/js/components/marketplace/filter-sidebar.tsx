import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { FilterOption, FilterOptions } from '@/types/marketplace';

export type StoreFilters = {
    platform: string[];
    region: string[];
    min: string;
    max: string;
};

function CheckboxGroup({
    title,
    options,
    selected,
    onChange,
}: {
    title: string;
    options: FilterOption[];
    selected: string[];
    onChange: (next: string[]) => void;
}) {
    return (
        <fieldset className="space-y-3">
            <legend className="mb-3 font-bold">{title}</legend>
            {options.map((option) => {
                const id = `${title}-${option.value}`;

                return (
                    <div key={option.value} className="flex items-center gap-3">
                        <Checkbox
                            id={id}
                            checked={selected.includes(option.value)}
                            onCheckedChange={(checked) =>
                                onChange(
                                    checked
                                        ? [...selected, option.value]
                                        : selected.filter(
                                              (v) => v !== option.value,
                                          ),
                                )
                            }
                        />
                        <Label htmlFor={id} className="flex-1 font-normal">
                            {option.value}
                        </Label>
                        <span className="text-xs text-muted-foreground">
                            {option.count}
                        </span>
                    </div>
                );
            })}
        </fieldset>
    );
}

/** Price range (in euros). Applied with the button/Enter so we don't fire a request per keystroke. */
function PriceRange({
    min,
    max,
    placeholderMin,
    placeholderMax,
    onApply,
}: {
    min: string;
    max: string;
    placeholderMin: string;
    placeholderMax: string;
    onApply: (min: string, max: string) => void;
}) {
    const [draftMin, setDraftMin] = useState(min);
    const [draftMax, setDraftMax] = useState(max);
    const invalid =
        draftMin !== '' &&
        draftMax !== '' &&
        Number(draftMin) > Number(draftMax);

    return (
        <form
            className="space-y-3"
            onSubmit={(event) => {
                event.preventDefault();

                if (!invalid) {
                    onApply(draftMin, draftMax);
                }
            }}
        >
            <h3 className="font-bold">Price (€)</h3>
            <div className="flex items-center gap-2">
                <Input
                    type="number"
                    min={0}
                    step="0.01"
                    inputMode="decimal"
                    aria-label="Minimum price"
                    placeholder={placeholderMin}
                    value={draftMin}
                    onChange={(e) => setDraftMin(e.target.value)}
                />
                <span className="text-muted-foreground">–</span>
                <Input
                    type="number"
                    min={0}
                    step="0.01"
                    inputMode="decimal"
                    aria-label="Maximum price"
                    placeholder={placeholderMax}
                    value={draftMax}
                    onChange={(e) => setDraftMax(e.target.value)}
                />
            </div>
            {invalid && (
                <p role="alert" className="text-sm text-destructive">
                    Minimum must not exceed maximum.
                </p>
            )}
            <Button type="submit" variant="secondary" className="w-full">
                Apply
            </Button>
        </form>
    );
}

export function FilterSidebar({
    options,
    filters,
    hasActiveFilters,
    onChange,
    onReset,
}: {
    options: FilterOptions | undefined;
    filters: StoreFilters;
    hasActiveFilters: boolean;
    onChange: (patch: Partial<StoreFilters>) => void;
    onReset: () => void;
}) {
    return (
        <aside
            aria-label="Filters"
            className="space-y-6 rounded-xl bg-card p-5"
        >
            <div className="flex items-center justify-between">
                <h2 className="text-lg font-bold">Filters</h2>
                {hasActiveFilters && (
                    <button
                        type="button"
                        onClick={onReset}
                        className="text-sm font-medium text-primary hover:underline"
                    >
                        Clear all
                    </button>
                )}
            </div>

            {options ? (
                <>
                    <CheckboxGroup
                        title="Platform"
                        options={options.platforms}
                        selected={filters.platform}
                        onChange={(platform) => onChange({ platform })}
                    />
                    <CheckboxGroup
                        title="Region"
                        options={options.regions}
                        selected={filters.region}
                        onChange={(region) => onChange({ region })}
                    />
                    <PriceRange
                        key={`${filters.min}-${filters.max}`}
                        min={filters.min}
                        max={filters.max}
                        placeholderMin={String(
                            Math.floor(options.price.min_cents / 100),
                        )}
                        placeholderMax={String(
                            Math.ceil(options.price.max_cents / 100),
                        )}
                        onApply={(min, max) => onChange({ min, max })}
                    />
                </>
            ) : (
                <p className="text-sm text-muted-foreground">
                    Loading filters…
                </p>
            )}
        </aside>
    );
}
