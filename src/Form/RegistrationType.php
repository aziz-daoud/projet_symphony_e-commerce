<?php
namespace App\Form;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
class RegistrationType extends AbstractType
{
 public function buildForm(FormBuilderInterface $b,array $o):void{$b->add('fullName',TextType::class,['label'=>'Full name','attr'=>['placeholder'=>'Alex Morgan']])->add('email',EmailType::class,['attr'=>['placeholder'=>'you@example.com']])->add('plainPassword',PasswordType::class,['mapped'=>false,'label'=>'Password','attr'=>['autocomplete'=>'new-password','minlength'=>8]])->add('save',SubmitType::class,['label'=>'Create account']);}
 public function configureOptions(OptionsResolver $r):void{$r->setDefaults(['csrf_protection'=>true,'csrf_token_id'=>'register']);}
}
