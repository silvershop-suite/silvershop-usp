<%-- One chosen icon in the order. Also the empty one the script fills in. Scope: a badge (Key, Label, URL). --%>
<li class="usp-badges-field__item" draggable="true" data-key="$Key.ATT">
    <button type="button" class="usp-badges-field__move" data-usp-move="-1" aria-label="<%t SilverShop\Usp\PaymentBadgesField.Earlier "Earlier" %>" title="<%t SilverShop\Usp\PaymentBadgesField.Earlier "Earlier" %>">&#8249;</button>
    <img src="$URL.ATT" alt="$Label.ATT" title="$Label.ATT" width="38" height="24" draggable="false">
    <button type="button" class="usp-badges-field__move" data-usp-move="1" aria-label="<%t SilverShop\Usp\PaymentBadgesField.Later "Later" %>" title="<%t SilverShop\Usp\PaymentBadgesField.Later "Later" %>">&#8250;</button>
</li>
