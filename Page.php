<?php
namespace atf\core;

abstract class Page extends AnObject
{
    /** @var string[]  array of names of CSS files to be included in the header */
    private $cssFiles = array();
    
    private $headerContentWritten = false;
    
    /** @var string[]  array of names of Javascript files to be included in the
    *   header. */
    private $jsFiles = array();
    
    /** @var bool  if true, CSS and JS file contents should be included in the
     * HTML output rather than simply being referenced from it. */
    public $oneFile = false;
    
    /** @var string  zero or more lines of style definitions to be injected into
     * the page header. */
    private $style = '';
    
    /** @var string  Page title */
    protected $title;

    public function __construct( string $title )
    {
        $this->title = $title;
    }

    public function AddCSS( $s )
    {
        foreach (func_get_args() as $arg) {
 	        if ($arg == '') continue;
            $this->style .= $arg;
            if ($arg[strlen($arg)-1] != "\n") $this->style .= "\n";
	    }
    }
    
    public function addCssFile( string $filename )
    {
        $this->cssFiles[] = $filename;
    }
    
    public function addJsFile( string $filename )
    {
        $this->jsFiles[] = $filename;
    }
    
    protected function postView()
    {
        echo "</body>\n</html>\n";
    }

    protected function prepare() {
        return;
    }
    
    /** Output HTML code which is to preceed the outputs of a sub-class
     * Note that every sub-class implementing this method is expected to call
     * its parent method before generating any output.
     *
     * The idea is that the PreView and PostView from each class are wrapped
     * around the view (including PreView and PostView) of subclasses.
     */
    protected function preView()
    {
        /** @todo Generate polyglot HTML (Html5 which is also valid XHTML) */
        //if (stripos( $_SERVER['HTTP_ACCEPT']??'', 'application/xhtml+xml') !==
        //                                                                  false) {
        //  header( "Content-Type: application/xhtml+xml; charset=UTF-8" );
        //}
        
        echo "<!DOCTYPE html>\n",
             "<html lang=en-gb>\n",
             "<head>\n";
        $this->writeHeaderContent();
        echo "</head>\n",
             "<body>\n";
        if (!$this->headerContentWritten)
            echo "<p class=error>Program error: header content not written";
    }

    public function process() {
        $this->prepare();
        $this->preView();
        $this->view();
        $this->postView();
    }
    
    protected function writeHeaderContent()
    {
        if (isset($_GET['onefile'])) $this->oneFile = true;
        
        echo "<meta name=robots content=noindex>\n",
             "<meta name=viewport content='width=device-width, initial-scale=1'>\n",
             "<title>{$this->title}</title>\n",
             "<link rel=icon href='../favicon.ico'>\n";
        foreach ($this->cssFiles as $filename) {
            if ($this->oneFile) {
                echo "<style>\n", file_get_contents( $filename ), "</style>\n";
            } else {
                $link = Html::Tag( 'link', 'rel','stylesheet', 'type','text/css',
                                           'href',$filename );
                echo $link;
            }
        }
        foreach ($this->jsFiles as $filename) {
            if ($this->oneFile) {
                echo "<script>\n", file_get_contents( $filename ), "</script>\n";
            } else {
                $link = Html::Tag( 'script', 'src',$filename );
                echo $link;
            }
        }
        if ($this->style) {
            echo "<style>\n{$this->style}</style>\n";
        }
        $file = basename( $_SERVER['SCRIPT_FILENAME'], '.php' );
        if (is_file( dirname( $_SERVER['SCRIPT_FILENAME'] ) . DIRECTORY_SEPARATOR . "$file.js" ))
            echo "<script src=$file.js></script>\n";
        $this->headerContentWritten = true;
    }
}
