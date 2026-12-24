<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ActivityLogger;
use CodeIgniter\Exceptions\PageNotFoundException;

class GalleryImagesController extends BaseController
{
    public function index(int $albumId): string
    {
        $db=db_connect();$album=$db->table('gallery_albums')->where('id',$albumId)->get()->getRowArray();if(!$album)throw PageNotFoundException::forPageNotFound();
        $images=$db->table('gallery_images')->where('album_id',$albumId)->orderBy('sort_order')->orderBy('id','DESC')->get()->getResultArray();
        return view('admin/gallery_images',['pageTitle'=>'Gallery photos','album'=>$album,'images'=>$images]);
    }

    public function upload(int $albumId): \CodeIgniter\HTTP\RedirectResponse
    {
        $db=db_connect();$album=$db->table('gallery_albums')->where('id',$albumId)->get()->getRowArray();if(!$album)throw PageNotFoundException::forPageNotFound();
        $post=$this->request->getPost();if(!$this->validateData($post,['title'=>'permit_empty|max_length[180]','caption'=>'permit_empty|max_length[1500]','sort_order'=>'permit_empty|is_natural']))return redirect()->back()->withInput()->with('errors',$this->validator->getErrors());
        $file=$this->request->getFile('image');
        if(!$file||!$file->isValid()||$file->hasMoved())return redirect()->back()->with('error','Choose a photo to upload.');
        if($file->getSizeByUnit('kb')>3072)return redirect()->back()->with('error','Photos must be 3 MB or smaller.');
        $mime=$file->getMimeType();$extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];if(!isset($extensions[$mime]))return redirect()->back()->with('error','Upload a valid JPEG, PNG, or WebP photo.');
        $dimensions=@getimagesize($file->getTempName());if(!$dimensions||$dimensions[0]>8000||$dimensions[1]>8000)return redirect()->back()->with('error','The image could not be verified or exceeds 8,000 px.');
        $directory=FCPATH.'uploads/gallery/';if(!is_dir($directory)&&!mkdir($directory,0750,true)&&!is_dir($directory))return redirect()->back()->with('error','The gallery folder is not writable.');
        $name=bin2hex(random_bytes(18)).'.'.$extensions[$mime];if(!$file->move($directory,$name))return redirect()->back()->with('error','The photo could not be saved.');
        $db->transStart();$db->table('gallery_images')->insert(['album_id'=>$albumId,'title'=>trim((string)($post['title']??''))?:null,'caption'=>trim((string)($post['caption']??''))?:null,'image_path'=>'uploads/gallery/'.$name,'sort_order'=>(int)($post['sort_order']??0),'status'=>in_array($post['status']??'published',['published','draft'],true)?$post['status']:'published','created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')]);$db->transComplete();
        if(!$db->transStatus())return redirect()->back()->with('error','The photo record could not be saved.');
        ActivityLogger::record('gallery.photo_added','gallery_images',(int)$db->insertID());return redirect()->to(church_path('admin/content/gallery/'.$albumId.'/images'))->with('success','Photo added to this album.');
    }

    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $db=db_connect();$photo=$db->table('gallery_images')->where('id',$id)->get()->getRowArray();if(!$photo)throw PageNotFoundException::forPageNotFound();
        $db->transStart();$db->table('gallery_images')->where('id',$id)->delete();$db->transComplete();if(!$db->transStatus())return redirect()->back()->with('error','The photo could not be deleted.');
        $path=$photo['image_path'];if(preg_match('~\Auploads/gallery/[a-f0-9]{36}\.(jpg|png|webp)\z~',$path)&&is_file(FCPATH.$path))@unlink(FCPATH.$path);
        ActivityLogger::record('gallery.photo_deleted','gallery_images',$id);return redirect()->to(church_path('admin/content/gallery/'.$photo['album_id'].'/images'))->with('success','Photo removed from album.');
    }
}
