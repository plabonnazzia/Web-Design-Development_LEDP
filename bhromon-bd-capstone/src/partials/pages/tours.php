<?php
/**
 * The tours list page body.
 *
 * @var array<string,mixed> $filters
 * @var array{rows:list<array<string,mixed>>,total:int,page:int,pages:int,per_page:int} $results
 * @var list<array{slug:string,name:string,count:int}> $divisions
 * @var array{min:int,max:int} $price_range
 * @var list<int> $wishlist_ids
 */

declare( strict_types=1 );
?>
<div class="container py-4 py-md-5">
	<header class="mb-4">
		<h1 class="h2 mb-2">All tours</h1>
		<p class="text-secondary mb-0">
			Eleven invented tours across the eight divisions. Filter them however you
			like — the list updates as you type, and the address bar keeps up so you
			can send the link to somebody.
		</p>
	</header>

	<?php partial( 'filters', array( 'filters' => $filters, 'divisions' => $divisions, 'price_range' => $price_range ) ); ?>

	<div data-results aria-busy="false">
		<?php
		partial(
			'tour-grid',
			array(
				'results'      => $results,
				'wishlist_ids' => $wishlist_ids,
				'filters'      => $filters,
			)
		);
		?>
	</div>

	<noscript>
		<p class="alert alert-info mt-4 mb-0">
			JavaScript is off, so the filters only apply when you press
			<strong>Apply</strong> — everything else on this page works the same.
		</p>
	</noscript>
</div>
