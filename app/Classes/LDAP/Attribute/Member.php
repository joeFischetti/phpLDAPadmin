<?php

namespace App\Classes\LDAP\Attribute;

use Illuminate\Contracts\View\View;

use App\Classes\LDAP\Attribute;
use App\Classes\Template;
use App\Interfaces\{ModalEditable,NoAttrTag};
use App\Ldap\Entry;

final class Member extends Attribute implements NoAttrTag,ModalEditable
{
	// Member entries we have already looked up, so each member is only queried once
	private static array $members = [];

	/**
	 * Return a description of a member, made up of the attributes configured in pla.member.display
	 *
	 * Multiple values of an attribute are separated with a comma, and attributes are separated with a dash.
	 *
	 * @param string $dn
	 * @return string|null NULL if nothing is configured, the member doesnt exist, or it has none of the attributes
	 */
	public function display(string $dn): ?string
	{
		if ((! ($attrs=config('pla.member.display'))) || (! ($o=$this->member($dn))))
			return NULL;

		return collect($attrs)
			->map(fn($attr)=>collect($o->getAttribute($attr))->filter()->join(', '))
			->filter()
			->join(' - ') ?: NULL;
	}

	public function dn_exists(string $dn): bool
	{
		// If we are displaying member attributes, the same query tells us if the member exists
		return config('pla.member.display')
			? (! is_null($this->member($dn)))
			: Entry::query()->setDN($dn)->exists();
	}

	/**
	 * Fetch a member, with only the attributes needed to display it
	 *
	 * @param string $dn
	 * @return Entry|null
	 */
	private function member(string $dn): ?Entry
	{
		if (! array_key_exists($dn,self::$members))
			self::$members[$dn] = Entry::query()
				->setDN($dn)
				->select(array_merge(['dn'],config('pla.member.display',[])))
				->read()
				->first() ?: NULL;

		return self::$members[$dn];
	}

	public function render(string $attrtag,int $index,?View $view=NULL,bool $edit=FALSE,bool $editable=FALSE,bool $new=FALSE,bool $updated=FALSE,?Template $template=NULL): View
	{
		return parent::render(
			attrtag: $attrtag,
			index: $index,
			view: view('components.attribute.value.member'),
			edit: $edit,
			editable: $editable,
			new: $new,
			updated: $updated,
			template: $template);
	}
}