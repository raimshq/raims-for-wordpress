/* global wp, raimsPaymentsEditor */
(() => {
	const { registerBlockType } = wp.blocks;
	const { createElement } = wp.element;
	const { Placeholder, TextControl } = wp.components;
	const { useBlockProps } = wp.blockEditor;

	registerBlockType('raims-payments/pix', {
		title: raimsPaymentsEditor.title,
		edit({ attributes, setAttributes }) {
			return createElement(
				'div',
				useBlockProps(),
				createElement(
					Placeholder,
					{ label: raimsPaymentsEditor.title, instructions: raimsPaymentsEditor.help },
					createElement(TextControl, {
						label: raimsPaymentsEditor.label,
						type: 'number',
						min: 1,
						value: attributes.buttonId || '',
						onChange(value) {
							const id = Number(value);
							setAttributes({ buttonId: Number.isSafeInteger(id) && id > 0 ? id : 0 });
						},
					})
				)
			);
		},
		save: () => null,
	});
})();
