my $old = <<'OLD';
$canuseitem = ($checklistitem->userid == $USER->id);
OLD
chop $old;
my $new = <<'NEW';
$canuseitem = true;
NEW
chop $new;
s/\Q$old\E/$new/ or die "X03 did not match";
