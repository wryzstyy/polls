@php $locked = ($mode ?? 'full') !== 'full'; @endphp
<div class="option-row">
    <input type="hidden" name="questions[{{ $i }}][option_ids][{{ $o }}]" value="{{ $id ?? '' }}">
    <input type="text" name="questions[{{ $i }}][options][{{ $o }}]" value="{{ $text }}" placeholder="Текст варианта">
    @unless ($locked)
        <button type="button" class="btn-secondary js-remove-option">×</button>
    @endunless
    @if ($errors->has("questions.$i.options.$o"))
        <div class="error" style="width:100%">{{ $errors->first("questions.$i.options.$o") }}</div>
    @endif
</div>