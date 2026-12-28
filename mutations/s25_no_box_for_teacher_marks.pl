my $old = <<'OLD';
!$item->is_heading() && ($own || $this->students_tick());
OLD
chop $old;
my $new = <<'NEW';
!$item->is_heading();
NEW
chop $new;
s/\Q$old\E/$new/ or die "S25 did not match";
