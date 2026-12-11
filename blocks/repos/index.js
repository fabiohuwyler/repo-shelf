/**
 * Editor UI for repo-shelf/repos. Plain JS, no build step needed.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const {
		PanelBody,
		TextControl,
		TextareaControl,
		SelectControl,
		RangeControl,
		ToggleControl,
		Placeholder,
		__experimentalToggleGroupControl: ToggleGroupControl,
		__experimentalToggleGroupControlOption: ToggleGroupControlOption,
	} = wp.components;
	const ServerSideRender = wp.serverSideRender;
	const metadata = { name: 'repo-shelf/repos' };

	function SourceControl( { value, onChange } ) {
		if ( ToggleGroupControl && ToggleGroupControlOption ) {
			return el(
				ToggleGroupControl,
				{
					label: __( 'Show', 'repo-shelf' ),
					value,
					onChange,
					isBlock: true,
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
				},
				el( ToggleGroupControlOption, { value: 'user', label: __( 'All of a user', 'repo-shelf' ) } ),
				el( ToggleGroupControlOption, { value: 'repos', label: __( 'Picked repos', 'repo-shelf' ) } )
			);
		}
		return el( SelectControl, {
			label: __( 'Show', 'repo-shelf' ),
			value,
			onChange,
			options: [
				{ value: 'user', label: __( 'All repos of a user or organization', 'repo-shelf' ) },
				{ value: 'repos', label: __( 'Hand-picked repositories', 'repo-shelf' ) },
			],
		} );
	}

	function Edit( { attributes, setAttributes } ) {
		const blockProps = useBlockProps();
		const a = attributes;
		const set = ( key ) => ( value ) => setAttributes( { [ key ]: value } );
		const isUser = a.source === 'user';
		const ready = isUser ? a.user.trim() !== '' : a.repos.trim() !== '';

		const sourcePanel = el(
			PanelBody,
			{ title: __( 'Source', 'repo-shelf' ) },
			el( SourceControl, { value: a.source, onChange: set( 'source' ) } ),
			el( 'div', { style: { height: '16px' } } ),
			isUser
				? el( TextControl, {
						label: __( 'GitHub user or organization', 'repo-shelf' ),
						value: a.user,
						onChange: set( 'user' ),
						placeholder: 'octocat',
						help: __( 'Lists public repositories. A profile URL works too.', 'repo-shelf' ),
						__nextHasNoMarginBottom: true,
				  } )
				: el( TextareaControl, {
						label: __( 'Repositories', 'repo-shelf' ),
						value: a.repos,
						onChange: set( 'repos' ),
						placeholder: 'WordPress/gutenberg\noctocat/Hello-World',
						help: __( 'One per line, as owner/name or a GitHub URL. Shown in this order.', 'repo-shelf' ),
						__nextHasNoMarginBottom: true,
				  } ),
			isUser &&
				el(
					Fragment,
					null,
					el( 'div', { style: { height: '16px' } } ),
					el( SelectControl, {
						label: __( 'Order by', 'repo-shelf' ),
						value: a.sort,
						onChange: set( 'sort' ),
						options: [
							{ value: 'updated', label: __( 'Recently updated', 'repo-shelf' ) },
							{ value: 'stars', label: __( 'Most stars', 'repo-shelf' ) },
							{ value: 'name', label: __( 'Name', 'repo-shelf' ) },
						],
						__nextHasNoMarginBottom: true,
					} ),
					el( RangeControl, {
						label: __( 'Number of repositories', 'repo-shelf' ),
						value: a.limit,
						onChange: set( 'limit' ),
						min: 1,
						max: 50,
						help: __( 'Maximum to show.', 'repo-shelf' ),
					} ),
					el( ToggleControl, {
						label: __( 'Include forks', 'repo-shelf' ),
						checked: a.includeForks,
						onChange: set( 'includeForks' ),
						__nextHasNoMarginBottom: true,
					} ),
					el( ToggleControl, {
						label: __( 'Include archived', 'repo-shelf' ),
						checked: a.includeArchived,
						onChange: set( 'includeArchived' ),
						__nextHasNoMarginBottom: true,
					} )
				)
		);

		const layoutPanel = el(
			PanelBody,
			{ title: __( 'Layout', 'repo-shelf' ) },
			el( RangeControl, {
				label: __( 'Columns', 'repo-shelf' ),
				value: a.columns,
				onChange: set( 'columns' ),
				min: 1,
				max: 6,
				help: __( 'Maximum per row. Cards wrap on small screens.', 'repo-shelf' ),
			} ),
			el( SelectControl, {
				label: __( 'Title heading level', 'repo-shelf' ),
				value: String( a.headingLevel ),
				onChange: ( v ) => setAttributes( { headingLevel: parseInt( v, 10 ) } ),
				options: [ 2, 3, 4, 5, 6 ].map( ( n ) => ( { value: String( n ), label: 'H' + n } ) ),
				__nextHasNoMarginBottom: true,
			} )
		);

		const toggles = [
			[ 'showOwner', __( 'Owner in title', 'repo-shelf' ) ],
			[ 'showDescription', __( 'Description', 'repo-shelf' ) ],
			[ 'showTopics', __( 'Topics', 'repo-shelf' ) ],
			[ 'showLanguage', __( 'Language', 'repo-shelf' ) ],
			[ 'showStars', __( 'Stars', 'repo-shelf' ) ],
			[ 'showForks', __( 'Forks', 'repo-shelf' ) ],
			[ 'showUpdated', __( 'Last updated', 'repo-shelf' ) ],
			[ 'showHomepage', __( 'Website link', 'repo-shelf' ) ],
		];

		const displayPanel = el(
			PanelBody,
			{ title: __( 'Card content', 'repo-shelf' ), initialOpen: false },
			toggles.map( ( [ key, label ] ) =>
				el( ToggleControl, {
					key,
					label,
					checked: a[ key ],
					onChange: set( key ),
					__nextHasNoMarginBottom: true,
				} )
			)
		);

		return el(
			Fragment,
			null,
			el( InspectorControls, null, sourcePanel, layoutPanel, displayPanel ),
			el(
				'div',
				blockProps,
				ready
					? el( ServerSideRender, {
							block: metadata.name,
							attributes: a,
							skipBlockSupportAttributes: true,
					  } )
					: el(
							Placeholder,
							{
								icon: 'media-code',
								label: __( 'GitHub Repositories', 'repo-shelf' ),
								instructions: isUser
									? __( 'Enter a GitHub user or organization name.', 'repo-shelf' )
									: __( 'Add repositories, one per line (owner/name).', 'repo-shelf' ),
							},
							el( SourceControl, { value: a.source, onChange: set( 'source' ) } ),
							isUser
								? el( TextControl, {
										label: __( 'User or organization', 'repo-shelf' ),
										hideLabelFromVision: true,
										value: a.user,
										onChange: set( 'user' ),
										placeholder: 'octocat',
										__nextHasNoMarginBottom: true,
								  } )
								: el( TextareaControl, {
										label: __( 'Repositories', 'repo-shelf' ),
										hideLabelFromVision: true,
										value: a.repos,
										onChange: set( 'repos' ),
										placeholder: 'WordPress/gutenberg',
										__nextHasNoMarginBottom: true,
								  } )
					  )
			)
		);
	}

	registerBlockType( metadata.name, {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
