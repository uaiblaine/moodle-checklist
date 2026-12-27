my $old = <<'OLD';
        $suffix = $this->get_completion_suffix();
        // Turn off
OLD
chop $old;
my $new = <<'NEW';
        $suffix = '';
        // Turn off
NEW
chop $new;
s/\Q$old\E/$new/ or die "F03 did not match";
