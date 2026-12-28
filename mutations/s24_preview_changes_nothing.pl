my $old = <<'OLD';
$this->canupdateown() ? student_page::MODE_OWN : student_page::MODE_PREVIEW;
OLD
chop $old;
my $new = <<'NEW';
student_page::MODE_OWN;
NEW
chop $new;
s/\Q$old\E/$new/ or die "S24 did not match";
