<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CustomerCardDiscountPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'type' => 'required|in:percent,price,product_item',
            'value' => ['nullable', 'required_unless:type,product_item', 'numeric', 'min:0', ...($this->input('type') === 'percent' ? ['max:100'] : [])],
            'products' => 'nullable|array',
            'products.*' => 'integer|distinct|exists:inventory,inventory_id',
            'rules' => 'nullable|array:product_types,categories,services,scrap_gold,scrap_silver',
        ];
        foreach (['product_types' => 'master_product_types,product_type_id', 'categories' => 'categories,id', 'services' => 'customer_card_services,id'] as $section => $table) {
            $rules["rules.$section"] = 'nullable|array';
            $rules["rules.$section.*"] = 'array:id,type,value';
            $rules["rules.$section.*.id"] = 'required|integer|distinct|exists:' . $table;
            $rules["rules.$section.*.type"] = 'required|in:percent,price';
            $rules["rules.$section.*.value"] = 'required|numeric|min:0';
        }
        foreach (['scrap_gold', 'scrap_silver'] as $section) {
            $rules["rules.$section"] = 'nullable|array:type,value';
            $rules["rules.$section.type"] = 'required_with:rules.' . $section . '.value|in:percent,price';
            $rules["rules.$section.value"] = 'nullable|numeric|min:0';
        }
        return $rules;
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            foreach (['product_types', 'categories', 'services', 'scrap_gold', 'scrap_silver'] as $section) {
                $rows = $this->input("rules.$section", []);
                if (!is_array($rows)) {
                    continue;
                }
                if (in_array($section, ['scrap_gold', 'scrap_silver'])) {
                    $rows = [$rows];
                }
                foreach ($rows as $index => $row) {
                    if (is_array($row) && ($row['type'] ?? null) === 'percent' && is_numeric($row['value'] ?? null) && $row['value'] > 100) {
                        $validator->errors()->add("rules.$section.$index.value", 'A százalék legfeljebb 100 lehet.');
                    }
                }
            }
        });
    }
}