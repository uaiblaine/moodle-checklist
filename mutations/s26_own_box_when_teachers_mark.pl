my $old = <<'OLD';
!$item->is_heading() && ($own || $this->students_tick());
OLD
chop $old;
my $new = <<'NEW';
!$item->is_heading() && $this->students_tick();
NEW
chop $new;
s/\Q$old\E/$new/ or die "S26 did not match";
