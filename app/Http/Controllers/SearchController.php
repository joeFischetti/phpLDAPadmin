<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

use App\Ldap\Entry;

class SearchController extends Controller
{
	private const LOGKEY = 'CSc';

	public function search(Request $request): Collection
	{
		$so = config('server');
		$term = preg_replace('/[;\'"()]+.*$/','',$request->term);

		Log::debug(sprintf('%s:Search term [%s], default filter [%s]',self::LOGKEY,$term,config('pla.search.filter') ?: 'NOT SET'));

		// We are searching for a value
		if (strpos($term,'=')) {
			list($attr,$value) = explode('=',$term,2);
			$ao = $so
				->schema('attributetypes',$attr);

			$value = trim($value);
			if (! Str::contains($value,'*'))
				$value .= '*';

			$result = collect();
			foreach ($so->baseDNs(FALSE) as $base) {
				$search = (new Entry)
					->in($base)
					->whereRaw($attr,'=',$value);

				$result = $result->merge($search->get($attr));
			}

			return $result
				->map(fn($item)=>[
					'name'=>$item->getDN(),
					'value'=>Crypt::encryptString($item->getDN()),
					'category'=>sprintf('%s%s: [%s=%s]',
						__('Result'),
						$ao->sub_str_rule() ? '' : sprintf('(%s)', __('No Sub Search')),
						$attr,
						$value)
				]);

		// We are searching for an entry, using the configured default search filter
		} elseif (($filter=config('pla.search.filter')) && strlen($term=trim($term))) {
			$filter = str_replace('%s',ldap_escape($term,'',LDAP_ESCAPE_FILTER),$filter);
			$display = config('pla.search.display',[]);

			$result = collect();
			foreach ($so->baseDNs(FALSE) as $base) {
				$search = (new Entry)
					->in($base)
					->rawFilter($filter)
					->limit(config('pla.search.limit',100));

				$x = $search->get(array_merge(['dn'],$display));
				Log::debug(sprintf('%s:Filter [%s] in [%s] returned [%d] entries',self::LOGKEY,$filter,$base,$x->count()));

				$result = $result->merge($x);
			}

			return $result
				->map(fn($item)=>[
					// Show the display attributes that have a value, otherwise the DN
					'name'=>collect($display)
						->map(fn($attr)=>$item->getFirstAttribute($attr))
						->filter()
						->join(' - ') ?: $item->getDN(),
					'value'=>Crypt::encryptString($item->getDN()),
					'category'=>sprintf('%s: [%s]',__('Result'),$term),
				])
				->sortBy('name',SORT_NATURAL|SORT_FLAG_CASE)
				->values();

		// We are searching for an attribute
		} else {
			$attrs = $so
				->schema('attributetypes')
				->sortBy('names_lc')
				->filter(fn($item)=>Str::contains($item->names_lc,strtolower($request->term)));

			return $attrs
				->map(fn($item)=>[
					'name'=>$item->names->first(),
					'value'=>'',
					'category'=>__('Select attribute...')
				])
				->values();
		}
	}
}