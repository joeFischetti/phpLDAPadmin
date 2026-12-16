@php
	$label = $value ? $o->display($value) : NULL;
@endphp

<div class="input-group has-validation">
	@if($label)
		<!-- The member's display attributes are shown in place of its DN, which stays in the (hidden) input below -->
		<div class="form-control rounded mb-1 member-display" title="{{ $value }}">{{ $label }}</div>
	@endif

	<input type="text"
		{{ $attributes->only('class')->class([
			'is-invalid'=>($e=$errors->get($o->name_lc.'.'.$dotkey))
		]) }}
		name="{{ $o->name_lc }}[{{ $attrtag }}][]"
		value="{{ $value }}"
		readonly
		@if($label) hidden @endif>

	@if($value)
		@if($o->dn_exists($value))
			<span class="input-group-end text-black-50"><a href="#{{ Crypt::encryptString($value) }}"><i class="fas fa-fw fa-external-link-alt"></i></a></span>
		@else
			<span class="input-group-end text-danger"><i class="fas fa-fw fa-ban" data-bs-toggle="tooltip" title="@lang('DN doesnt exist')"></i></span>
		@endif
	@else
		<span class="input-group-end"></span>
	@endif

	<x-form.invalid-feedback :errors="$e"/>
</div>

@section('page-scripts')
	<!-- attribute.value.member -->
	<script type="text/javascript">
		$(document).ready(function() {
			// When clicking on a member, redirect to that entry
			$('attribute#{{ $o->name_lc }} a').on('click',function() {
				location.replace(web_base+$(this).attr('href'));
				location.reload();
				return false;
			})
		});
	</script>
@append