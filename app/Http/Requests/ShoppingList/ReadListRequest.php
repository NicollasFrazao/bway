<?php

declare(strict_types=1);

namespace App\Http\Requests\ShoppingList;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\ValidationException;

/**
 * The list a shopper typed, to read into products to confirm.
 *
 * The text is never kept: a refused text goes back to the list page with the errors but without
 * the text in the session, since a list may say more about a person than they meant to store.
 */
final class ReadListRequest extends FormRequest
{
    /**
     * The inputs never flashed to the session when the form is refused.
     *
     * @var list<string>
     */
    private array $dontFlash = ['list_text'];

    /**
     * The route a refused form goes back to.
     *
     * @var string
     */
    protected $redirectRoute = 'shopping-list';

    /**
     * Describes the shape of the input: a text of at most `services.list_parser.max_length`
     * characters.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'list_text' => ['required', 'string', 'max:'.Config::integer('services.list_parser.max_length')],
        ];
    }

    /**
     * Returns the text typed.
     */
    public function listText(): string
    {
        return $this->string('list_text')->toString();
    }

    /**
     * Goes back to the list page with the errors, flashing every input but those in $dontFlash.
     *
     * @throws ValidationException always.
     */
    protected function failedValidation(Validator $validator): never
    {
        throw new ValidationException(
            $validator,
            redirect($this->getRedirectUrl())
                ->withInput($this->except($this->dontFlash))
                ->withErrors($validator->errors(), $this->errorBag),
        );
    }
}
