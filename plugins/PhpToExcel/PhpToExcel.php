<?php
Requirer::file("plugins.PhpToExcel.xlsxwriter");

class PhpToExcel {

	public $header = array();
	public $PhpToExcel;
	public $data = array();
	public $row = 0;
	public $colls = array("A", "B", "C", "D", "E", "F", "G", "H", "I", "J", "K", "L", "M", "N", "O", "P", "Q", "R", "S", "T", "U", "V", "W", "X", "Y", "Z");
	
    public function __construct() {
    	$this->PhpToExcel = new XLSXWriter();
    	$this->PhpToExcel->setAuthor(Cupcake::$conf["name"]);
    	
    	/*
    	 * $this->PHPExcel = new PHPExcel();
    	
//     	Set document properties
    	$this->PHPExcel->getProperties()
    		->setCreator(Cupcake::$conf["name"])
    		->setLastModifiedBy(Cupcake::$conf["name"])
    		->setTitle("Office 2007 XLSX Document")
    		->setSubject("Office 2007 XLSX Document")
    		->setDescription("Document for Office 2007 XLSX, generated using PHP classes.")
    		->setKeywords("office 2007 openxml php")
    		->setCategory("Result file");
    	
 		$this->PHPExcel->setActiveSheetIndex(0);
    	 */
    }
    
    public function setHeader($header) {
    	$this->header = $header;
    }
    
    public function addRow($row) {
    	$this->data[] = $row;
/*     	$writer->writeSheet($row);
    	$this->row++;
// 		dbg($row);
    	$coll = 0;
    	
    	foreach ($row as $v) {
   		$objRichText = new PHPExcel_RichText();
		$objRichText->createText($v);
		
		$this->PHPExcel
			->setActiveSheetIndex(0)
			->setCellValue($this->getCellName($coll, $this->row), $objRichText);

			$coll++;
    	} */
    	
    }
    
    public function render($filename, $extension) {
    	
    	$filename .= "." . $extension;
    	header('Content-disposition: attachment; filename="'.XLSXWriter::sanitize_filename($filename).'"');
    	header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
    	header('Content-Transfer-Encoding: binary');
    	header('Cache-Control: must-revalidate');
    	header('Pragma: public');
    	
    	$this->PhpToExcel->writeSheet($this->data, 'Plan1', $this->header);
    	$this->PhpToExcel->writeToStdOut();
    	
    	/* // Redirect output to a client’s web browser (Excel2007)
    	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    	header('Content-Disposition: attachment;filename="'.$filename.'.'.$extension.'"');
    	header('Cache-Control: max-age=0');
    	
    	// If you're serving to IE 9, then the following may be needed
    	header('Cache-Control: max-age=1');
    	
    	// If you're serving to IE over SSL, then the following may be needed
    	header ('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
    	header ('Last-Modified: '.gmdate('D, d M Y H:i:s').' GMT'); // always modified
    	header ('Cache-Control: cache, must-revalidate'); // HTTP/1.1
    	header ('Pragma: public'); // HTTP/1.0
    	
    	$objWriter = PHPExcel_IOFactory::createWriter($this->PHPExcel, 'Excel2007');
    	$objWriter->save('php://output');
    	
    	exit; */
    }
    
    public function getCellName($coll, $row) {
    	$extra = ceil(($coll+1)/26);
    	$extra--;
    	
    	$cellName = '';
    	if($extra > 0) {
    		$cellName = $this->colls[($extra-1)];
    		$coll -= ($extra*26);
    	}
    	
    	$cellName .= $this->colls[$coll] . $row;
//     	dbg($cellName);
    	
    	return $cellName;
    }
}
