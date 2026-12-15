<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Pure-PHP helper to read both CSV and XLSX spreadsheets and build
 * styled multi-sheet OOXML (.xlsx) demo templates without external Composer deps.
 */
class Spreadsheet_helper {

	/**
	 * Read rows from a .csv or .xlsx file as 0-indexed arrays matching fgetcsv().
	 */
	public function read_rows($file_path) {
		if (!file_exists($file_path)) {
			return array();
		}
		$ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
		if ($ext === 'xlsx' || $this->_is_zip_file($file_path)) {
			return $this->_read_xlsx_rows($file_path);
		}
		$rows = array();
		$fh = fopen($file_path, 'r');
		if (!$fh) {
			return array();
		}
		while (($row = fgetcsv($fh, 0, ',')) !== false) {
			$rows[] = $row;
		}
		fclose($fh);
		return $rows;
	}

	/**
	 * Generate styled .xlsx binary content from a demo CSV source.
	 */
	public function build_demo_xlsx_bytes($type, $csv_path, $extra_sheets = array()) {
		if (!file_exists($csv_path) || !class_exists('ZipArchive')) {
			return false;
		}
		$csv_rows = $this->read_rows($csv_path);
		if (empty($csv_rows)) {
			return false;
		}

		$headers = $csv_rows[0];
		$data_rows = array_slice($csv_rows, 1);

		if ($type === 'items') {
			$sheet1_name = 'Items Demo Sheet';
			$required_indices = array(0, 1, 4, 8, 9, 10, 11, 12, 13);
			$notes_map = array(
				0  => 'Unique item name (duplicate item names are skipped)',
				1  => 'Category name (auto-created if new)',
				2  => 'Unique SKU (optional; non-empty duplicate SKU is skipped)',
				3  => 'HSN code',
				4  => 'Unit name (e.g. PCS, SET; auto-created if new)',
				5  => 'Low stock alert quantity (number)',
				6  => 'Brand name (auto-created if new)',
				7  => 'Batch / lot number',
				8  => 'Base purchase price before tax',
				9  => 'Tax name (e.g. Tax 0%)',
				10 => 'Tax percentage (e.g. 0)',
				11 => '"Inclusive" or "Exclusive"',
				12 => 'Selling price',
				13 => 'Initial warehouse opening stock quantity',
				14 => 'Custom barcode (non-empty duplicate barcode is skipped)',
				15 => 'Seller points (number)',
				16 => 'Short item description',
				17 => '"Percentage" or "Fixed"',
				18 => 'Discount value (number)',
				19 => 'Maximum Retail Price (MRP)',
				20 => '"Rotavator", "Harvester", or "Spare Parts"',
			);
		} elseif ($type === 'purchase') {
			$sheet1_name = 'Purchase Demo Sheet';
			$required_indices = array(2, 4, 5);
			$notes_map = array(
				0  => 'Optional bill/invoice reference (e.g. BILL-1001). Same Reference + Supplier + Date merges rows into 1 Purchase Bill. Existing Reference for same supplier is skipped as duplicate.',
				1  => 'Purchase Date (DD-MM-YYYY or YYYY-MM-DD, e.g. 14-12-2026). Defaults to today if blank.',
				2  => 'REQUIRED: Exact existing Supplier Name, Supplier Code, or Mobile # (see Store Reference tab).',
				3  => '"Received", "Pending", or "Ordered" (default "Received"). Only Received adds stock & supplier due.',
				4  => 'REQUIRED: Existing Item Code (e.g. IT020001), SKU, Barcode, or Exact Item Name.',
				5  => 'REQUIRED: Purchase quantity (must be > 0).',
				6  => 'Unit Purchase Price (>= 0). Leave blank to use item default purchase price.',
				7  => '"Percentage" or "Fixed" (per-unit fixed or total line %; default "Percentage").',
				8  => 'Item discount number (>= 0; default 0).',
				9  => 'Tax name (e.g. "Tax 0%", "VAT"). Blank uses item default tax.',
				10 => '"Exclusive" or "Inclusive". Blank uses item default tax type.',
				11 => 'Bill-level Other Charges (put once on 1st row of multi-row bill, or same value; default 0).',
				12 => 'Bill-level Discount Type: "Percentage" or "Fixed" (default "Percentage").',
				13 => 'Bill-level Discount value (>= 0; default 0).',
				14 => 'Paid amount for the bill (>= 0, <= Grand Total). Default 0 (Unpaid/Due).',
				15 => 'Payment type when Paid > 0 (e.g. "CASH", "BANK", "CHEQUE"; default "CASH").',
				16 => 'Optional Account Name from Store Reference (e.g. "Cash", "City Bank") to record debit entry.',
				17 => 'Optional purchase note saved on the bill.',
			);
		} else {
			$sheet1_name = 'Customers Demo Sheet';
			$required_indices = array(0);
			$notes_map = array(
				0  => 'Customer full name (duplicate names are skipped)',
				1  => 'Mobile number (unique; duplicate mobiles are skipped)',
				2  => 'Email address (unique if provided)',
				3  => 'Alternative phone',
				4  => 'GST / VAT number',
				5  => 'TIN / Tax number',
				6  => 'Previous due customer owes shop (default 0). Negative value (e.g. -2500) auto-adds as Opening Advance.',
				7  => 'Credit limit (-1 for no limit)',
				8  => 'Billing country (e.g. Bangladesh)',
				9  => 'Billing state / district',
				10 => 'Billing postal code',
				11 => 'Billing city',
				12 => 'Billing street address',
				13 => 'Google Maps / URL link',
				14 => 'Shipping country',
				15 => 'Shipping state / district',
				16 => 'Shipping postal code',
				17 => 'Shipping city',
				18 => 'Shipping street address',
				19 => 'Shipping map / URL link',
				20 => 'Opening advance shop owes customer / customer credit (default 0; creates opening advance entry).',
			);
		}

		$col_styles1 = array();
		$guide_rows = array(
			array('COL #', 'COLUMN HEADER', 'REQUIREMENT', 'FORMAT & DUPLICATE RULES'),
		);
		$guide_row_kinds = array('header');

		foreach ($headers as $idx => $hdr_name) {
			$is_req = in_array($idx, $required_indices, true);
			$col_styles1[] = $is_req ? 'req' : 'opt';
			$guide_rows[] = array(
				(string)($idx + 1),
				(string)$hdr_name,
				$is_req ? 'REQUIRED' : 'Optional',
				isset($notes_map[$idx]) ? $notes_map[$idx] : '',
			);
			$guide_row_kinds[] = $is_req ? 'tag_req' : (($idx % 2 === 0) ? 'even' : 'odd');
		}

		$sheet1_rows = array($headers);
		$sheet1_kinds = array('header');
		foreach ($data_rows as $r_idx => $r) {
			// Ensure row length matches header count
			$padded = array_pad(array_slice($r, 0, count($headers)), count($headers), '');
			$sheet1_rows[] = $padded;
			$sheet1_kinds[] = ($r_idx % 2 === 0) ? 'even' : 'odd';
		}

		$sheets = array(
			array(
				'name'       => $sheet1_name,
				'rows'       => $sheet1_rows,
				'col_styles' => $col_styles1,
				'row_kinds'  => $sheet1_kinds,
				'freeze_row' => 2,
			),
			array(
				'name'       => 'Column Guide',
				'rows'       => $guide_rows,
				'col_styles' => array('meta', 'req', 'req', 'opt'),
				'row_kinds'  => $guide_row_kinds,
				'freeze_row' => 2,
			),
		);

		if (!empty($extra_sheets) && is_array($extra_sheets)) {
			foreach ($extra_sheets as $ex) {
				if (!empty($ex['name']) && !empty($ex['rows'])) {
					$sheets[] = $ex;
				}
			}
		}

		$tmp_file = tempnam(sys_get_temp_dir(), 'bsh_xlsx_');
		if (!$tmp_file) {
			return false;
		}
		$this->_write_xlsx_package($tmp_file, $sheets);
		$bytes = file_get_contents($tmp_file);
		@unlink($tmp_file);
		return $bytes;
	}

	private function _is_zip_file($file_path) {
		$fh = @fopen($file_path, 'rb');
		if (!$fh) { return false; }
		$sig = fread($fh, 2);
		fclose($fh);
		return ($sig === 'PK');
	}

	private function _col_letters_to_index($letters) {
		$letters = strtoupper($letters);
		$len = strlen($letters);
		$idx = 0;
		for ($i = 0; $i < $len; $i++) {
			$idx = ($idx * 26) + (ord($letters[$i]) - 64);
		}
		return max(0, $idx - 1);
	}

	private function _col_index_to_letters($idx_one_based) {
		$letter = '';
		while ($idx_one_based > 0) {
			$mod = ($idx_one_based - 1) % 26;
			$letter = chr(65 + $mod) . $letter;
			$idx_one_based = (int)(($idx_one_based - $mod) / 26);
		}
		return $letter;
	}

	private function _read_xlsx_rows($file_path) {
		if (!class_exists('ZipArchive')) {
			return array();
		}
		$zip = new ZipArchive();
		if ($zip->open($file_path) !== true) {
			return array();
		}

		$shared_strings = array();
		$ss_xml_raw = $zip->getFromName('xl/sharedStrings.xml');
		if ($ss_xml_raw !== false) {
			libxml_use_internal_errors(true);
			$ss_xml = simplexml_load_string($ss_xml_raw);
			if ($ss_xml !== false && isset($ss_xml->si)) {
				foreach ($ss_xml->si as $si) {
					if (isset($si->t)) {
						$shared_strings[] = (string)$si->t;
					} elseif (isset($si->r)) {
						$txt = '';
						foreach ($si->r as $run) {
							$txt .= (string)$run->t;
						}
						$shared_strings[] = $txt;
					} else {
						$shared_strings[] = '';
					}
				}
			}
			libxml_clear_errors();
		}

		// Locate first worksheet via workbook.xml + rels, falling back to sheet1.xml
		$sheet_path = 'xl/worksheets/sheet1.xml';
		$wb_raw = $zip->getFromName('xl/workbook.xml');
		$rels_raw = $zip->getFromName('xl/_rels/workbook.xml.rels');
		if ($wb_raw !== false && $rels_raw !== false) {
			libxml_use_internal_errors(true);
			$wb_xml = simplexml_load_string($wb_raw);
			$rels_xml = simplexml_load_string($rels_raw);
			if ($wb_xml !== false && $rels_xml !== false && isset($wb_xml->sheets->sheet[0])) {
				$attrs = $wb_xml->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
				$rid = isset($attrs['id']) ? (string)$attrs['id'] : '';
				if ($rid !== '') {
					foreach ($rels_xml->Relationship as $rel) {
						if ((string)$rel['Id'] === $rid) {
							$target = ltrim((string)$rel['Target'], '/');
							$sheet_path = (strpos($target, 'xl/') === 0) ? $target : ('xl/' . $target);
							break;
						}
					}
				}
			}
			libxml_clear_errors();
		}

		$sheet_raw = $zip->getFromName($sheet_path);
		if ($sheet_raw === false) {
			$sheet_raw = $zip->getFromName('xl/worksheets/sheet1.xml');
		}
		$zip->close();

		if ($sheet_raw === false) {
			return array();
		}

		libxml_use_internal_errors(true);
		$sheet_xml = simplexml_load_string($sheet_raw);
		libxml_clear_errors();
		if ($sheet_xml === false || !isset($sheet_xml->sheetData->row)) {
			return array();
		}

		$rows = array();
		foreach ($sheet_xml->sheetData->row as $row_node) {
			$row_cells = array();
			$max_col = -1;
			$seq_col = 0;
			foreach ($row_node->c as $cell) {
				$ref = (string)$cell['r'];
				if (preg_match('/^([A-Z]+)\d+$/i', $ref, $m)) {
					$col_idx = $this->_col_letters_to_index($m[1]);
				} else {
					$col_idx = $seq_col;
				}
				$seq_col = $col_idx + 1;
				if ($col_idx > $max_col) {
					$max_col = $col_idx;
				}

				$type = (string)$cell['t'];
				$val = '';
				if ($type === 's') {
					$s_idx = (int)$cell->v;
					$val = isset($shared_strings[$s_idx]) ? $shared_strings[$s_idx] : '';
				} elseif ($type === 'inlineStr') {
					if (isset($cell->is->t)) {
						$val = (string)$cell->is->t;
					} elseif (isset($cell->is->r)) {
						foreach ($cell->is->r as $run) {
							$val .= (string)$run->t;
						}
					}
				} elseif ($type === 'b') {
					$val = ((string)$cell->v === '1') ? '1' : '0';
				} elseif (isset($cell->v)) {
					$val = (string)$cell->v;
				}
				$row_cells[$col_idx] = $val;
			}
			if ($max_col >= 0) {
				$dense = array();
				for ($i = 0; $i <= $max_col; $i++) {
					$dense[] = isset($row_cells[$i]) ? $row_cells[$i] : '';
				}
				$rows[] = $dense;
			}
		}
		return $rows;
	}

	private function _write_xlsx_package($output_path, $sheets) {
		$shared_strings = array();
		$string_map = array();
		$add_str = function($val) use (&$shared_strings, &$string_map) {
			$s = (string)$val;
			if (!isset($string_map[$s])) {
				$string_map[$s] = count($shared_strings);
				$shared_strings[] = $s;
			}
			return $string_map[$s];
		};

		$sheet_xmls = array();
		foreach ($sheets as $s_idx => $sheet) {
			$rows = $sheet['rows'];
			$col_count = count($rows[0]);
			$widths = array_fill(0, $col_count, 14);
			foreach ($rows as $r) {
				foreach ($r as $c_idx => $val) {
					$need = min(46, max(13, strlen((string)$val) + 5));
					if ($need > $widths[$c_idx]) {
						$widths[$c_idx] = $need;
					}
				}
			}

			$xw = new XMLWriter();
			$xw->openMemory();
			$xw->startDocument('1.0', 'UTF-8', 'yes');
			$xw->startElement('worksheet');
			$xw->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
			$xw->writeAttribute('xmlns:r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');

			$xw->startElement('sheetViews');
			$xw->startElement('sheetView');
			$xw->writeAttribute('workbookViewId', '0');
			if ($s_idx === 0) {
				$xw->writeAttribute('tabSelected', '1');
			}
			if ($sheet['freeze_row'] > 1) {
				$xw->startElement('pane');
				$xw->writeAttribute('ySplit', (string)($sheet['freeze_row'] - 1));
				$xw->writeAttribute('topLeftCell', 'A' . $sheet['freeze_row']);
				$xw->writeAttribute('activePane', 'bottomLeft');
				$xw->writeAttribute('state', 'frozen');
				$xw->endElement();
			}
			$xw->endElement();
			$xw->endElement();

			$xw->startElement('sheetFormatPr');
			$xw->writeAttribute('defaultRowHeight', '20');
			$xw->endElement();

			$xw->startElement('cols');
			foreach ($widths as $c_idx => $w) {
				$xw->startElement('col');
				$xw->writeAttribute('min', (string)($c_idx + 1));
				$xw->writeAttribute('max', (string)($c_idx + 1));
				$xw->writeAttribute('width', (string)$w);
				$xw->writeAttribute('customWidth', '1');
				$xw->endElement();
			}
			$xw->endElement();

			$xw->startElement('sheetData');
			foreach ($rows as $r_idx => $r) {
				$row_num = $r_idx + 1;
				$kind = isset($sheet['row_kinds'][$r_idx]) ? $sheet['row_kinds'][$r_idx] : 'odd';
				$xw->startElement('row');
				$xw->writeAttribute('r', (string)$row_num);
				$xw->writeAttribute('ht', ($kind === 'header') ? '26' : '21');
				$xw->writeAttribute('customHeight', '1');

				foreach ($r as $c_idx => $val) {
					$cell_ref = $this->_col_index_to_letters($c_idx + 1) . $row_num;
					$c_tag = isset($sheet['col_styles'][$c_idx]) ? $sheet['col_styles'][$c_idx] : 'opt';
					$style_idx = $this->_resolve_style($kind, $c_tag, $c_idx);

					$xw->startElement('c');
					$xw->writeAttribute('r', $cell_ref);
					$xw->writeAttribute('s', (string)$style_idx);

					$str_val = (string)$val;
					if ($kind !== 'header' && $kind !== 'tag_req' && $str_val !== '' && is_numeric($str_val) && !preg_match('/^0\d+/', $str_val) && strlen($str_val) <= 10) {
						$xw->writeElement('v', $str_val);
					} else {
						$xw->writeAttribute('t', 's');
						$xw->writeElement('v', (string)$add_str($str_val));
					}
					$xw->endElement();
				}
				$xw->endElement();
			}
			$xw->endElement(); // sheetData

			$last_col = $this->_col_index_to_letters($col_count);
			$xw->startElement('autoFilter');
			$xw->writeAttribute('ref', 'A1:' . $last_col . count($rows));
			$xw->endElement();

			$xw->endElement(); // worksheet
			$sheet_xmls[] = $xw->outputMemory();
		}

		$zip = new ZipArchive();
		if ($zip->open($output_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
			throw new RuntimeException('Cannot create XLSX archive.');
		}
		$count = count($sheets);
		$zip->addFromString('[Content_Types].xml', $this->_content_types_xml($count));
		$zip->addFromString('_rels/.rels', $this->_root_rels_xml());
		$zip->addFromString('xl/workbook.xml', $this->_workbook_xml($sheets));
		$zip->addFromString('xl/_rels/workbook.xml.rels', $this->_workbook_rels_xml($count));
		$zip->addFromString('xl/styles.xml', $this->_styles_xml());
		$zip->addFromString('xl/sharedStrings.xml', $this->_shared_strings_xml($shared_strings));
		foreach ($sheet_xmls as $idx => $xml) {
			$zip->addFromString('xl/worksheets/sheet' . ($idx + 1) . '.xml', $xml);
		}
		$zip->close();
	}

	private function _resolve_style($row_kind, $col_tag, $col_idx) {
		if ($row_kind === 'header') {
			if ($col_tag === 'req') { return 1; }
			if ($col_tag === 'meta') { return 3; }
			return 2;
		}
		if ($row_kind === 'tag_req') {
			return ($col_idx === 2) ? 4 : 5;
		}
		return ($row_kind === 'even') ? 6 : 7;
	}

	private function _content_types_xml($count) {
		$out = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
			'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
			'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' .
			'<Default Extension="xml" ContentType="application/xml"/>' .
			'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' .
			'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' .
			'<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>';
		for ($i = 1; $i <= $count; $i++) {
			$out .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
		}
		$out .= '</Types>';
		return $out;
	}

	private function _root_rels_xml() {
		return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
			'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
			'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' .
			'</Relationships>';
	}

	private function _workbook_xml($sheets) {
		$out = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
			'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
			'<sheets>';
		foreach ($sheets as $i => $s) {
			$out .= '<sheet name="' . htmlspecialchars($s['name'], ENT_XML1) . '" sheetId="' . ($i + 1) . '" r:id="rId' . ($i + 1) . '"/>';
		}
		$out .= '</sheets></workbook>';
		return $out;
	}

	private function _workbook_rels_xml($count) {
		$out = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
			'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
		for ($i = 1; $i <= $count; $i++) {
			$out .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
		}
		$out .= '<Relationship Id="rId' . ($count + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
		$out .= '<Relationship Id="rId' . ($count + 2) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>';
		$out .= '</Relationships>';
		return $out;
	}

	private function _shared_strings_xml($strings) {
		$xw = new XMLWriter();
		$xw->openMemory();
		$xw->startDocument('1.0', 'UTF-8', 'yes');
		$xw->startElement('sst');
		$xw->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
		$xw->writeAttribute('count', (string)count($strings));
		$xw->writeAttribute('uniqueCount', (string)count($strings));
		foreach ($strings as $s) {
			$xw->startElement('si');
			$xw->writeElement('t', $s);
			$xw->endElement();
		}
		$xw->endElement();
		return $xw->outputMemory();
	}

	private function _styles_xml() {
		return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="4">
    <font><sz val="10"/><color rgb="FF2B1D14"/><name val="Arial"/></font>
    <font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Arial"/></font>
    <font><b/><sz val="10"/><color rgb="FF991B1B"/><name val="Arial"/></font>
    <font><b/><sz val="10"/><color rgb="FF2B1D14"/><name val="Arial"/></font>
  </fonts>
  <fills count="8">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFB3122E"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF7A4E24"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF2B1D14"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFBE9EB"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFAF6EE"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FFD8CFC2"/></left>
      <right style="thin"><color rgb="FFD8CFC2"/></right>
      <top style="thin"><color rgb="FFD8CFC2"/></top>
      <bottom style="thin"><color rgb="FFD8CFC2"/></bottom>
      <diagonal/>
    </border>
  </borders>
  <cellStyleXfs count="1">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
  </cellStyleXfs>
  <cellXfs count="8">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="1" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="1" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="2" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="3" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>
    <xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>
    <xf numFmtId="0" fontId="0" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>
  </cellXfs>
</styleSheet>';
	}
}
