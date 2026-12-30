{*
**
*  2009-2022 Tecnoacquisti.com
*
*  For support feel free to contact us on our website at http://www.tecnoacquisti.comda spedire con
*
*  @author    Arte e Informatica <admin@arteinformatica.eu>
*  @copyright 2009-2022 Arte e Informatica
*  @license   MIT
*
*}

    <div class="carrriers-previews">
        {if $carrier_name != ''}
        <strong>{if $tracking != ''}{l s='Shipped with' mod='tec_carriers'}:{else}{l s='To ship with' mod='tec_carriers'}:{/if}</strong> {$carrier_name|escape:'htmlall':'UTF-8'} ({$carrier_delay|escape:'htmlall':'UTF-8'})
        {if $tracking != ''}<strong>{l s='Tracking' mod='tec_carriers'}</strong>: {$tracking|escape:'htmlall':'UTF-8'}{/if}
        {/if}
    </div>
