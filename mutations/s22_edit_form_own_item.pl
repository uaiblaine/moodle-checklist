my $old = <<'OLD';
isset($ownitems[$editid]) && $this->canaddown ? $editid : 0;
OLD
chop $old;
my $new = <<'NEW';
$editid;
NEW
chop $new;
s/\Q$old\E/$new/ or die "S22 did not match";
