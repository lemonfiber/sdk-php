<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

use Lemonfiber\Sdk\ActionRequest;
use Lemonfiber\Sdk\Concealed;

/**
 * The `plugin-update` action, as the contract lists it.
 *
 * `offer`, `approved`, `declined` carry the operator's yes to what it would cost.
 */
final class PluginUpdateAction extends ActionRequest
{
    /**
     * The action's name, as the command line spells it.
     */
    public const string ACTION = 'plugin-update';

    /** @var Concealed<list<string>> */
    public readonly Concealed $inputs;

    /**
     * @param  string|null  $offer  Carries the operator's yes. What was read before answering — the offer a repair's yes was read in, the listing a restore's was, what a replacement would stop — as it named itself.
     * @param  string|null  $plugin  The plugin an update or a removal acts on, by the id the record of what is installed lists it under.
     * @param  string|null  $source  Where a plugin comes from: its name in the catalogue, its directory on this machine or the `plugin.toml` inside it, or a git repository, at a branch, tag or commit named after its last `@`. An update given none takes the plugin's own id in the catalogue.
     * @param  list<array{pem: string}|array{issuer: string, repository: string, subject: string}>  $signers  Who the operator names as signing a plugin's images: each a P-256 public key as `{"pem": …}`, or a keyless identity as `{"issuer": …, "subject": …, "repository": …}`. Checked for a source the operator names, and never applied to a plugin named from the catalogue or the bundle.
     * @param  list<string>  $approved  Carries the operator's yes. Every value a recipe would carry elsewhere that is approved, as `value@destination`, every privileged shape, as `shape@service`, and every credential granted to a plugin, as `setting@plugin`, exactly as the reading lists them.
     * @param  list<string>  $declined  Carries the operator's yes. Every credential of another service a plugin's reading names that the operator declines, as `setting@plugin`, exactly as the reading lists it: it does not cross, and the install or update goes on without it.
     * @param  Concealed<list<string>>|list<string>  $inputs  Every value the operator supplies for an input a recipe asks for, as `name=value`. What follows the `=` may be a secret, and is never repeated back.
     */
    public function __construct(
        public readonly ?string $offer = null,
        public readonly ?string $plugin = null,
        public readonly ?string $source = null,
        public readonly array $signers = [],
        public readonly array $approved = [],
        public readonly array $declined = [],
        #[\SensitiveParameter] Concealed|array $inputs = [],
    ) {
        $this->inputs = Concealed::hiding($inputs);
    }

    public function action(): string
    {
        return self::ACTION;
    }

    /**
     * @return list<string>
     */
    public function consent(): array
    {
        return ['offer', 'approved', 'declined'];
    }

    /**
     * The same request, asking what it would do rather than doing it.
     */
    public function rehearsed(): static
    {
        return $this->asRehearsal();
    }

    /**
     * @return array<string, mixed>
     */
    protected function arguments(): array
    {
        return [
            'offer' => $this->offer,
            'plugin' => $this->plugin,
            'source' => $this->source,
            'signers' => $this->signers,
            'approved' => $this->approved,
            'declined' => $this->declined,
            'inputs' => $this->inputs->reveal(),
        ];
    }
}
