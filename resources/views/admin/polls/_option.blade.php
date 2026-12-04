<div class="option-row">
    <input type="text" name="questions[{{ $i }}][options][{{ $o }}]" value="{{ $text }}" placeholder="Текст варианта">
    <button type="button" class="btn-secondary js-remove-option">×</button>
    @if ($errors->has("questions.$i.options.$o"))
        <div class="error" style="width:100%">{{ $errors->first("questions.$i.options.$o") }}</div>
    @endif
</div>