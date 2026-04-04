<?php
include 'config/config.php';

echo "<h1>UmVirt Linux kernel configuration checker</h1>";

$set=@$_REQUEST['set'];

/*
if (!$set){
echo "Select checks set:";
$s="";
foreach($config['sets'] as $z)
{
$s.= "<li><a href=?set=$z>$z</a>";
}

echo "<ul>$s</ul>";


exit;
}
*/

$file=@$_REQUEST['file'];

if(@$_FILES['userfile']['tmp_name']){
$file=$_FILES['userfile']['tmp_name'];
}

if (!$file){
echo "<p>This is easy to use web-service to check Linux kernels configuration online. No sophisticated tools and configuration is needed. All is needed is web-browser. Some lightweight terminal web-browsers can be used.";
echo "<p>It's kind of quality check tool aimed to provide better experience for end-users.";
echo "<p>Just select a checks set and upload a kernel config file to continue...";
}else{
echo "Check another  config file:";
}

$s="";
$c=0;
foreach($config['sets'] as $z)
{
$selected="";
if($c==0)
{
$selected="selected";
}
$s.= "<option value=$z>$z</option>";
}
$setselect="<select name=set>$s</select>";

?>
<p>
<form enctype="multipart/form-data" method="POST">
File: <input name="userfile" type="file" /><br>
Set: <?php echo $setselect;?><br/>
<input type="submit" value="Send config File" /><br/>
</form>
</p>
<?php
$maxfilesize=ini_get('upload_max_filesize');
$maxpostsize=ini_get('post_max_size');

echo 'Limits: '.$maxfilesize.'/'.$maxpostsize;


if (!$file){

exit;

}else{
echo "<h2>Checked file</h2>";
echo "Name: ".@$_FILES['userfile']['name']."<br/>";
echo "Size: ".@$_FILES['userfile']['size']." bytes <br/>";
echo "MD5 checksum: ".md5($_FILES['userfile']['tmp_name'])."<br/>";

echo "<h2>Checks set</h2>";
echo "Code: ".$set."<br/>";
}

//$set='amd64';
//$file='sample/config';
$setfile='checks/'.$set.'.json';


$vars=array();

$x=json_decode(file_get_contents($setfile),true);
$lc=File($file);
foreach($lc as $line_){
$line=trim($line_);
if(strlen($line)>0)
{
if($line[0]!='#')
{
$row=explode('=',$line);
if(substr($row[0],0,7)=='CONFIG_')
{
if($row[1][0]=='"')
{
$value=substr($row[1],1,strlen($row[1])-2);
}else{
$value=$row[1];
}

$vars[substr($row[0],7)]=$value;
//."<br>";
}
}
}
}

//NULL value
if(count($x['checks'])){
echo '<h2>Check results</h2>';
foreach($x['checks'] as $check){
echo '<h3>'.$check['title'].'</h3>';
foreach($check['values'] as $key=>$val){
$cs_=0;

if($val=='NULL'){
if(!$vars[$key])
{
$cs_=1;
}
}

//y value
if($val=='y'){
if($vars[$key]=='y')
{
$cs_=1;
}
}

//m value
if($val=='m'){
if($vars[$key]=='m')
{
$cs_=1;
}
}


//m/y value
if($val=='m/y'){
if($vars[$key]=='y')
{
$cs_=1;
}
if($vars[$key]=='m')
{
$cs_=1;
}
}

//string value
if($val){
if($vars[$key]==$val)
{
$cs_=1;
}
}

$cs=($cs_? 'OK' : 'FAIL');
$s=$cs.' '.$key.' '.($vars[$key]?$vars[$key]:'NULL').' '.$val;

if($cs_){
echo $s.'<br>';
}else{
echo '<b>'.$s.'</b><br>';
}

}

}
}



//var_dump($vars);
//var_dump($x,$file);
