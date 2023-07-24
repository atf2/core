<?php
namespace atf\Core;

use atf\OSM;

abstract class Page extends AnObject
{
    private $headerContentWritten = false;
    
    /** @var string  Page title */
    protected $title;

    public function __construct( string $title )
    {
        $this->title = $title;
    }
    
    protected function PostView()
    {
        echo "</body>\n</html>\n";
    }

    protected function Prepare() {
        return;
    }
    
    /** Output HTML code which is to preceed the outputs of a sub-class
     * Note that every sub-class implementing this method is expected to call
     * its parent method before generating any output.
     *
     * The idea is that the PreView and PostView from each class are wrapped
     * around the view (including PreView and PostView) of subclasses.
     */
    protected function PreView()
    {
        /** @todo Generate polyglot HTML (Html5 which is also valid XHTML) */

        echo "<!DOCTYPE html>\n",
             "<html lang=en-gb>\n",
             "<head>\n";
        $this->WriteHeaderContent();
        echo "</head>\n",
             "<body>\n";
        if (!$this->headerContentWritten)
            echo "<p class=error>Program error: header content not written";
    }

    public function Process() {
        $this->Prepare();
        $this->PreView();
        $this->View();
        $this->PostView();
    }
    
    protected function WriteHeaderContent()
    {
        echo "<meta name=robots content=noindex>\n",
             "<meta name=viewport content='width=device-width, initial-scale=1'>\n",
             "<title>{$this->title}</title>\n",
             "<link rel=icon href='../favicon.ico'>\n",
             "<link href=app.css rel=stylesheet>\n",
             "<script src=app.js></script>\n";
        $file = basename( $_SERVER['SCRIPT_FILENAME'], '.php' );
        if (is_file( dirname( $_SERVER['SCRIPT_FILENAME'] ) . DIRECTORY_SEPARATOR . "$file.js" ))
            echo "<script src=$file.js></script>\n";
        $this->headerContentWritten = true;
    }
}
