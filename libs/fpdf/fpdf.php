<?php
define('FPDF_VERSION','1.81');
class FPDF
{
protected $page;protected $n;protected $offsets;protected $buffer;protected $pages;protected $state;protected $compress;protected $k;protected $w;protected $h;protected $DefOrientation;protected $CurOrientation;protected $PageFormats;protected $DefPageFormat;protected $CurPageFormat;protected $PageWidth;protected $PageHeight;protected $CurRotation;protected $Margins;protected $lMargin;protected $tMargin;protected $rMargin;protected $bMargin;protected $cMargin;protected $x;protected $y;protected $lasth;protected $LineWidth;protected $fontpath;protected $CoreFonts;protected $fonts;protected $FontFiles;protected $diffs;protected $FontFamily;protected $FontStyle;protected $underline;protected $CurrentFont;protected $FontSizePt;protected $FontSize;protected $DrawColor;protected $FillColor;protected $TextColor;protected $ColorFlag;protected $WithAlpha;protected $ws;protected $images;protected $PageLinks;protected $links;protected $AutoPageBreak;protected $PageBreakTrigger;protected $InHeader;protected $InFooter;protected $ZoomMode;protected $LayoutMode;protected $title;protected $subject;protected $author;protected $keywords;protected $creator;protected $AliasNbPages;protected $AliasNbPagesRegex;protected $PDFVersion;
function __construct($orientation='P',$unit='mm',$size='A4'){
if(extension_loaded('mbstring')){mb_internal_encoding('UTF-8');}
$this->fontpath=dirname(__FILE__);
$this->CoreFonts=array('courier'=>'Courier','courierB'=>'Courier-Bold','courierI'=>'Courier-Oblique','courierBI'=>'Courier-BoldOblique','helvetica'=>'Helvetica','helveticaB'=>'Helvetica-Bold','helveticaI'=>'Helvetica-Oblique','helveticaBI'=>'Helvetica-BoldOblique','times'=>'Times-Roman','timesB'=>'Times-Bold','timesI'=>'Times-Italic','timesBI'=>'Times-BoldItalic','symbol'=>'Symbol','zapfdingbats'=>'ZapfDingbats');
$this->fonts=array();$this->FontFiles=array();$this->diffs=array();$this->images=array();$this->links=array();$this->InHeader=false;$this->InFooter=false;$this->WithAlpha=false;$this->ZoomMode='default';$this->LayoutMode='default';$this->title='';$this->subject='';$this->author='';$this->keywords='';$this->creator='FPDF';$this->AliasNbPages='{nb}';$this->AliasNbPagesRegex='/\{nb\}/';$this->PDFVersion='1.3';$this->state=0;$this->SetMargins(10,10);$this->SetAutoPageBreak(true,10);$this->SetDisplayMode('default','default');$this->SetCompression(true);$this->SetLineWidth(0.2);$this->SetDrawColor(0);$this->SetFillColor(0);$this->SetTextColor(0);$this->SetFont('Helvetica','',12);$this->SetFontSize(12);
$this->_init($orientation,$unit,$size);
}
protected function _init($orientation,$unit,$size){$this->page=0;$this->n=2;$this->buffer='';$this->pages=array();$this->PageFormats=array('A3'=>array(841.89,1190.55),'A4'=>array(595.28,841.89),'A5'=>array(420.94,595.28),'Letter'=>array(612,792),'Legal'=>array(612,1008));$this->DefPageFormat=is_string($size)?$this->PageFormats[$size]:$size;$this->CurPageFormat=$this->DefPageFormat;$orient=strtoupper($orientation);$this->DefOrientation=$orient;$this->CurOrientation=$orient;$this->k=$this->_getk($unit);$this->w=$this->DefPageFormat[0]/$this->k;$this->h=$this->DefPageFormat[1]/$this->k;$this->PageWidth=$this->w;$this->PageHeight=$this->h;$this->CurRotation=0;$this->SetMargins(10,10);$this->SetAutoPageBreak(true,10);$this->cMargin=2;$this->LineWidth=0.2;$this->SetDisplayMode('default','default');}
protected function _getk($unit){switch($unit){case 'pt':return 1;case 'mm':return 72/25.4;case 'cm':return 72/2.54;case 'in':return 72;default:return 72/25.4;}}
function SetDisplayMode($zoom,$layout){$this->ZoomMode=$zoom;$this->LayoutMode=$layout;}
function SetMargins($left,$top,$right=null){$this->lMargin=$left;$this->tMargin=$top;$this->rMargin=$right===null?$left:$right;$this->x=$left;$this->y=$top;}
function SetAutoPageBreak($auto,$margin=0){$this->AutoPageBreak=$auto;$this->bMargin=$margin;$this->PageBreakTrigger=$this->PageHeight-$margin;}
function SetCompression($compress){$this->compress=$compress;}
function SetLineWidth($width){$this->LineWidth=$width;}
function SetDrawColor($r,$g=null,$b=null){if($g===null){$this->DrawColor=sprintf('%.3f G',$r/255);}else{$this->DrawColor=sprintf('%.3f %.3f %.3f RG',$r/255,$g/255,$b/255);}}
function SetFillColor($r,$g=null,$b=null){if($g===null){$this->FillColor=sprintf('%.3f g',$r/255);}else{$this->FillColor=sprintf('%.3f %.3f %.3f rg',$r/255,$g/255,$b/255);}if($this->FillColor!='0 g')$this->ColorFlag=true;}
function SetTextColor($r,$g=null,$b=null){if($g===null){$this->TextColor=sprintf('%.3f g',$r/255);}else{$this->TextColor=sprintf('%.3f %.3f %.3f rg',$r/255,$g/255,$b/255);}if($this->TextColor!='0 g')$this->ColorFlag=true;}
function SetFont($family,$style='',$size=0){$family=strtolower($family);$style=strtoupper($style);$this->FontFamily=$family;$this->FontStyle=$style;$this->FontSizePt=$size>0?$size:$this->FontSizePt;$this->FontSize=$this->FontSizePt/$this->k;$this->CurrentFont=array('name'=>$family,'Style'=>$style,'SizePt'=>$this->FontSizePt,'Size'=>$this->FontSize);} 
function SetFontSize($size){$this->FontSizePt=$size;$this->FontSize=$size/$this->k;}
function AddPage($orientation='',$size=''){if($this->state==3)$this->Error('The document is closed');$this->page++;$this->pages[$this->page]='';$this->state=2;$this->x=$this->lMargin;$this->y=$this->tMargin;}
function Cell($w,$h=0,$txt='',$border=0,$ln=0,$align='',$fill=false,$link=''){ $h = $h ?: 6; if($this->y+$h>$this->PageBreakTrigger && $this->AutoPageBreak){$this->AddPage($this->CurOrientation);} $s=sprintf("BT %.2f %.2f Td /F1 %.2f Tf (%s) Tj ET",($this->x)*$this->k,($this->PageHeight-$this->y-$h)*$this->k,$this->FontSizePt,$this->_escape($txt));$this->_out($s);$this->x+=$w; $this->lasth=$h; if($ln>0){$this->x=$this->lMargin;$this->y+=$h;}}
function Ln($h=null){$this->x=$this->lMargin;$this->y+=$h===null?($this->lasth>0?$this->lasth:5):$h;}
function Output($dest='I',$name='doc.pdf',$isUTF8=false){$this->state=3;$out=$this->_getbuffer();if($dest=='F'){ $dir=dirname($name); if(!is_dir($dir)) @mkdir($dir,0777,true); file_put_contents($name,$out); return $name;} header('Content-Type: application/pdf');header('Content-Length: '.strlen($out));header('Content-Disposition: inline; filename="'.basename($name).'"');echo $out;}
protected function _getbuffer(){return "%PDF-1.3\n".$this->buffer."\n%%EOF";}
protected function _escape($s){return str_replace(array('\\','(',')'),array('\\\\','\(','\)'),$s);} 
protected function _out($s){$this->buffer.=$s."\n";}
function Error($msg){ throw new \Exception($msg); }
}
?>
