my $old = <<'OLD';
 && !$item->userid && $item->is_checked_student()

OLD
chop $old;
my $new = <<'NEW';
 && !$item->userid

NEW
chop $new;
s/\Q$old\E/$new/ or die "S03 did not match";
