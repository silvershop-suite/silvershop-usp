<%-- Tick the payment icons and put the chosen ones in order. client/js/payment-badges-field.js keeps the hidden input in
     step. Scope: the field. --%>
<div class="usp-badges-field" data-usp-badges>
    <input type="hidden" name="$Name.ATT" id="$ID" value="$Value.ATT" data-usp-value>

    <% if $OfferedNow %><p class="usp-badges-field__hint"><%t SilverShop\Usp\PaymentBadgesField.OfferedNow "Customers can pay with this now: {methods}. Tick only what they can really choose." methods=$OfferedNow %></p><% end_if %>

    <div class="usp-badges-field__chosen">
        <p class="usp-badges-field__title" id="{$ID}_order"><%t SilverShop\Usp\PaymentBadgesField.Order "Shown in this order" %></p>
        <p class="usp-badges-field__empty" data-usp-empty<% if $Chosen %> hidden<% end_if %>><%t SilverShop\Usp\PaymentBadgesField.Empty "Nothing chosen: the shop shows no payment icons." %></p>
        <ol class="usp-badges-field__order" aria-labelledby="{$ID}_order" data-usp-chosen>
            <% loop $Chosen %><% include SilverShop/Usp/PaymentBadgesFieldItem %><% end_loop %>
        </ol>
        <template data-usp-item><% include SilverShop/Usp/PaymentBadgesFieldItem %></template>
        <p class="visually-hidden sr-only" aria-live="polite" data-usp-status></p>
    </div>

    <% loop $Groups %>
    <fieldset class="usp-badges-field__group">
        <legend class="usp-badges-field__title">$Title</legend>
        <div class="usp-badges-field__options">
            <% loop $Badges %>
            <label class="usp-badges-field__option">
                <input type="checkbox" value="$Key.ATT" data-usp-tick data-label="$Label.ATT"<% if $IsChosen %> checked<% end_if %>>
                <img src="$URL.ATT" alt="" width="38" height="24" loading="lazy">
                <span>$Label</span>
            </label>
            <% end_loop %>
        </div>
    </fieldset>
    <% end_loop %>
</div>
