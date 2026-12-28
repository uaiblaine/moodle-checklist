my $old = <<'OLD';
            $mode = student_page::MODE_REPORT;
OLD
chop $old;
my $new = <<'NEW';
            $mode = student_page::MODE_OWN;
NEW
chop $new;
s/\Q$old\E/$new/ or die "S23 did not match";
